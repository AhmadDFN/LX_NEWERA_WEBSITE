<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Policies\MemberManagementPolicy;
use App\Services\ActivityLogger;
use App\Services\RosterData;
use App\Support\RolePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AccountController
{
    public function index(Request $request)
    {
        $roles = RolePreview::effective($request) === UserRole::Superadmin ? ['user', 'management'] : ['user'];

        $ownerArea = $request->segment(1) === 'superadmin' && RolePreview::effective($request) === UserRole::Superadmin;
        $ownerProfile = $ownerArea ? $request->user()->playerProfile()->with(['placements', 'gameAccounts'])->first() : null;

        return Inertia::render('admin/Accounts', [
            'ownerProfile' => $ownerProfile,
            'ownerProfileAction' => $ownerArea ? '/superadmin/accounts/'.$request->user()->id.'/profile' : null,
            'unlinkedStaff' => $ownerArea && Schema::hasColumn('player_profiles', 'official_staff_key') ? PlayerProfile::whereNull('user_id')->whereNotNull('official_staff_key')
                ->with(['placements', 'gameAccounts'])->orderBy('staff_display_order')->orderBy('ign')->get() : [],
            'accounts' => User::query()->whereIn('role', $roles)->when(in_array('management', $roles, true), fn ($q) => $q->with(['playerProfile.placements', 'playerProfile.gameAccounts']))->orderBy('username')->paginate(25, ['id', 'name', 'username', 'role', 'is_active', 'email']),
            'rosterOptions' => $request->segment(1) === 'superadmin' ? ['divisions' => Division::with('teams:id,division_id,name')->get(['id', 'slug', 'name']), 'classes' => RosterData::CLASSES, 'vehicles' => RosterData::VEHICLES] : null,
            'base' => '/'.$request->segment(1).'/accounts', 'roles' => $roles,
        ]);
    }

    public function store(Request $request, MemberManagementPolicy $policy)
    {
        $role = $this->requestedRole($request, UserRole::User);
        $this->authorize($request, $policy, $role);
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $data, $role) {
            $user = new User;
            $user->forceFill($data + ['role' => $role])->save();
            $this->log($request, $user, 'create', [], $this->snapshot($user));
        });

        return back();
    }

    public function update(Request $request, User $account, MemberManagementPolicy $policy)
    {
        DB::transaction(function () use ($request, $account, $policy) {
            $user = User::query()->lockForUpdate()->findOrFail($account->id);
            $this->authorize($request, $policy, $user->role);
            $role = $this->requestedRole($request, $user->role);
            $this->authorize($request, $policy, $role);
            $before = $this->snapshot($user);
            $data = $this->validated($request, $user);
            if (array_key_exists('email', $data) && $data['email'] !== $user->email) {
                $user->email_verified_at = null;
            }
            $user->forceFill($data + ['role' => $role])->save();
            if (array_key_exists('is_active', $data)) {
                $user->playerProfile?->update(['status' => $data['is_active'] ? 'active' : 'inactive']);
            }
            $this->log($request, $user, array_key_exists('password', $data) ? 'update_credentials' : 'update', $before, $this->snapshot($user));
        });

        return back();
    }

    public function destroy(Request $request, User $account, MemberManagementPolicy $policy)
    {
        DB::transaction(function () use ($request, $account, $policy) {
            $user = User::query()->lockForUpdate()->findOrFail($account->id);
            $this->authorize($request, $policy, $user->role);
            $before = $this->snapshot($user);
            $user->playerProfile?->update(['status' => 'inactive']);
            $user->delete();
            $this->log($request, $user, 'delete', $before, []);
        });

        return back();
    }

    private function authorize(Request $request, MemberManagementPolicy $policy, UserRole $role): void
    {
        abort_unless($policy->permits($request->user(), RolePreview::effective($request), $role), 403);
    }

    private function requestedRole(Request $request, UserRole $default): UserRole
    {
        return $request->has('role') ? UserRole::from($request->validate(['role' => ['required', Rule::enum(UserRole::class)]])['role']) : $default;
    }

    private function validated(Request $request, ?User $user = null): array
    {
        foreach (['username', 'email'] as $key) {
            if (is_string($request->input($key))) {
                $request->merge([$key => strtolower(trim($request->input($key)))]);
            }
        }
        $required = $user ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'required', 'string', 'max:100'],
            'username' => [$required, 'required', 'alpha_dash:ascii', 'max:64', 'not_in:irzell', Rule::unique('users')->ignore($user?->id)],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'password' => [$required, 'required', 'confirmed', Password::defaults()],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'profile' => ['prohibited'], 'pathway' => ['prohibited'],
        ]);
    }

    private function snapshot(User $user): array
    {
        return $user->only('username', 'name', 'role', 'is_active');
    }

    private function log(Request $request, User $user, string $action, array $before, array $after): void
    {
        ActivityLogger::record($request, 'accounts', $action, 'Perubahan akun', 'user', $user->id, $before, $after);
    }
}
