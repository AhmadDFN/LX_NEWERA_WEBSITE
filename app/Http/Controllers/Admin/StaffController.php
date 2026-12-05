<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\FeatureFlag;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\RosterAvatar;
use App\Services\RosterData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Throwable;

class StaffController
{
    public function index()
    {
        return redirect('/superadmin/accounts');
    }

    public function store(Request $request)
    {
        return $this->persist($request, new User);
    }

    public function update(Request $request, User $account)
    {
        return $this->persist($request, $account);
    }

    public function profile(Request $request, User $account, RosterData $rules, RosterAvatar $avatars)
    {
        abort_unless($account->role === UserRole::Management, 403);
        $request->validate(['avatar' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'], 'pathway' => ['sometimes', 'required', 'in:competitive,casual']]);
        abort_if($request->hasFile('avatar') && ! FeatureFlag::enabled('avatar_upload'), 403);
        $freshAvatar = $request->hasFile('avatar') ? $avatars->store($request->file('avatar')) : null;
        try {
            $old = DB::transaction(function () use ($request, $account, $rules, $freshAvatar) {
                $account = User::query()->lockForUpdate()->findOrFail($account->id);
                abort_unless($account->role === UserRole::Management, 403);
                $profile = $account->playerProfile()->first() ?? new PlayerProfile(['user_id' => $account->id]);
                $existing = $profile->exists;
                $input = $request->hasFile('avatar') ? $rules->uploadFields($request->all()) : $request->all();
                if (! $existing) {
                    $input['pathway'] = $this->initialPathway($input['ign'] ?? null);
                }
                $data = $rules->validate($input, $profile);
                $before = $existing ? $rules->snapshot($profile) : [];
                $old = $profile->avatar_path;
                $rules->save($profile, ($freshAvatar ? ['avatar_path' => $freshAvatar] : []) + $data);
                ActivityLogger::record($request, 'staff', 'profile.update', 'Profil pengurus diperbarui', 'user', $account->id, $before, $rules->snapshot($profile));

                return $old;
            });
        } catch (Throwable $e) {
            $avatars->remove($freshAvatar);
            throw $e;
        }
        if ($freshAvatar) {
            $avatars->remove($old);
        }

        return back();
    }

    private function initialPathway(mixed $ign): string
    {
        return in_array($ign, ['IronFist`LX', 'Xua`LX', 'Tuff`LX'], true) ? 'competitive' : 'casual';
    }

    private function persist(Request $request, User $account)
    {
        abort_if($account->exists && $account->role !== UserRole::Management, 403);

        return DB::transaction(function () use ($request, $account) {
            if ($account->exists) {
                $account = User::query()->lockForUpdate()->findOrFail($account->id);
                abort_unless($account->role === UserRole::Management, 403);
            }
            $profile = $account->exists ? $account->playerProfile : null;
            $required = $account->exists ? 'sometimes' : 'required';
            foreach (['username', 'email'] as $key) {
                if (is_string($request->input($key))) {
                    $request->merge([$key => strtolower(trim($request->input($key)))]);
                }
            }
            $data = $request->validate([
                'name' => [$required, 'required', 'string', 'max:100'], 'username' => [$required, 'required', 'alpha_dash:ascii', 'max:64', 'not_in:irzell', Rule::unique('users')->ignore($account->id)],
                'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($account->id)], 'password' => [$required, 'required', 'confirmed', Password::defaults()],
                'ign' => [$profile ? 'sometimes' : 'required', 'required', 'string', 'max:100', Rule::unique('player_profiles')->ignore($profile?->id)],
                'title' => ['nullable', 'string', 'max:100'], 'pathway' => ['sometimes', 'required', Rule::in(['competitive', 'casual'])], 'status' => ['sometimes', 'required', 'in:active,inactive'], 'role' => ['prohibited'],
            ]);
            $publicFields = ['ign', 'title', 'pathway', 'status'];
            $before = $account->only('name', 'username', 'is_active') + ['profile' => $profile?->only($publicFields)];
            $account->forceFill(collect($data)->only(['name', 'username', 'email', 'password'])->all() + ['role' => UserRole::Management]);
            if ($account->isDirty('email')) {
                $account->email_verified_at = null;
            }
            $account->save();
            $fields = collect($data)->only($publicFields)->all();
            if (! $profile) {
                $fields['pathway'] = $this->initialPathway($fields['ign']);
                $fields['status'] ??= $account->is_active ? 'active' : 'inactive';
                $profile = $account->playerProfile()->create($fields);
            } else {
                $profile->update($fields);
            }
            ActivityLogger::record($request, 'staff', isset($data['password']) ? 'staff.credentials' : 'staff.update', 'Perubahan akun pengurus', 'user', $account->id, $before, $account->fresh()->only('name', 'username', 'is_active') + ['profile' => $profile->only($publicFields)]);

            return back();
        });
    }
}
