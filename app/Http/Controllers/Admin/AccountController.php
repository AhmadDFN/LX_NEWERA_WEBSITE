<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Policies\MemberManagementPolicy;
use App\Services\ActivityLogger;
use App\Services\CredentialSecurity;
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

        $requestedRole = $request->query('role');
        $accountRole = in_array($requestedRole, $roles, true) ? $requestedRole : null;

        $ownerArea = $request->segment(1) === 'superadmin' && RolePreview::effective($request) === UserRole::Superadmin;
        $ownerProfile = $ownerArea ? $request->user()->playerProfile()->with(['placements', 'gameAccounts'])->first() : null;

        return Inertia::render('admin/Accounts', [
            'ownerProfile' => $ownerProfile,
            'ownerProfileAction' => $ownerArea ? '/superadmin/accounts/'.$request->user()->id.'/profile' : null,
            'unlinkedStaff' => $ownerArea && Schema::hasColumn('player_profiles', 'official_staff_key') ? PlayerProfile::whereNull('user_id')->whereNotNull('official_staff_key')
                ->with(['placements', 'gameAccounts'])->orderBy('staff_display_order')->orderBy('ign')->get() : [],
            'accountRole' => $accountRole,
            'accounts' => User::query()->whereIn('role', $accountRole ? [$accountRole] : $roles)
                ->when(in_array('management', $roles, true), fn ($q) => $q->with(['playerProfile.placements', 'playerProfile.gameAccounts']))
                ->orderBy('username')->paginate(25, ['id', 'name', 'username', 'role', 'is_active', 'email'])
                ->appends(['role' => $accountRole]),
            'rosterOptions' => $request->segment(1) === 'superadmin' ? ['divisions' => Division::with('teams:id,division_id,name')->get(['id', 'slug', 'name']), 'classes' => RosterData::CLASSES, 'vehicles' => RosterData::VEHICLES] : null,
            'base' => '/'.$request->segment(1).'/accounts', 'roles' => $roles,
        ]);
    }

    public function store(Request $request, MemberManagementPolicy $policy)
    {
        $role = $this->requestedRole($request, UserRole::User);
        $this->authorize($request, $policy, $role);
        $data = $this->validated($request);
        $profileId = $this->officialProfileId($request, $role);
        DB::transaction(function () use ($request, $data, $role, $profileId) {
            $profile = $profileId ? $this->unlinkedOfficialProfile($profileId) : null;
            if ($profile) {
                abort_if(isset($data['is_active']) && (bool) $data['is_active'] !== ($profile->status === 'active'), 422, 'Status akun dan profil harus sama.');
                $data['is_active'] = $profile->status === 'active';
            }
            $user = new User;
            $user->forceFill($data + ['role' => $role])->save();
            $this->log($request, $user, 'create', [], $this->snapshot($user));
            if ($profile) {
                $this->linkOfficialProfile($request, $profile, $user);
            }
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
            $profileId = $this->officialProfileId($request, $role);
            $currentProfile = $user->playerProfile()->lockForUpdate()->first();
            abort_if($currentProfile?->official_staff_key !== null && $role !== UserRole::Management, 422, 'Akun pengurus resmi tidak dapat diturunkan selama terhubung.');
            $profile = null;
            if ($profileId) {
                abort_unless($user->role === UserRole::Management && $currentProfile === null, 422, 'Pilih akun management yang belum memiliki profil.');
                $profile = $this->unlinkedOfficialProfile($profileId);
                abort_if(($profile->status === 'active') !== (bool) ($data['is_active'] ?? $user->is_active), 422, 'Status akun dan profil harus sama.');
            }
            if (array_key_exists('email', $data) && $data['email'] !== $user->email) {
                $user->email_verified_at = null;
            }
            $user->forceFill($data + ['role' => $role]);
            CredentialSecurity::save($user);
            if (array_key_exists('is_active', $data)) {
                $user->playerProfile?->update(['status' => $data['is_active'] ? 'active' : 'inactive']);
            }
            $this->log($request, $user, array_key_exists('password', $data) ? 'update_credentials' : 'update', $before, $this->snapshot($user));
            if ($profile) {
                $this->linkOfficialProfile($request, $profile, $user);
            }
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

    private function officialProfileId(Request $request, UserRole $role): ?int
    {
        $value = $request->validate(['official_profile_id' => ['nullable', 'integer', 'min:1']])['official_profile_id'] ?? null;
        if ($value === null) {
            return null;
        }
        abort_unless($request->segment(1) === 'superadmin' && RolePreview::effective($request) === UserRole::Superadmin && $role === UserRole::Management, 403);
        abort_unless(Schema::hasColumn('player_profiles', 'official_staff_key'), 503);

        return (int) $value;
    }

    private function unlinkedOfficialProfile(int $id): PlayerProfile
    {
        $profile = PlayerProfile::query()->lockForUpdate()->findOrFail($id);
        abort_unless($profile->official_staff_key !== null && $profile->official_staff_key !== 'irzell' && $profile->user_id === null, 422, 'Profil resmi tidak tersedia untuk ditautkan.');

        return $profile;
    }

    private function linkOfficialProfile(Request $request, PlayerProfile $profile, User $user): void
    {
        $profile->update(['user_id' => $user->id]);
        ActivityLogger::record($request, 'staff', 'official.link', 'Akun pengurus ditautkan ke profil resmi', 'player_profile', $profile->id, ['user_id' => null], ['user_id' => $user->id]);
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
