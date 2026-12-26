<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\FeatureFlag;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CredentialSecurity;
use App\Services\RosterData;
use App\Support\RolePreview;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $preview = RolePreview::current($request);

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => ! $preview && $request->user() instanceof MustVerifyEmail && $request->user()->email !== null,
            'profile' => $preview ? [
                'name' => 'View As',
                'username' => '',
                'email' => null,
                'email_verified_at' => null,
                'role' => $preview->value,
                'is_active' => true,
            ] : $request->user()->only('name', 'username', 'email', 'email_verified_at', 'role', 'is_active'),
            'rosterProfile' => $preview === null && Schema::hasTable('player_profiles')
                ? PersonalRosterController::projection($request->user()->playerProfile)
                : null,
            'rosterOptions' => ['classes' => RosterData::CLASSES, 'vehicles' => RosterData::VEHICLES],
            'canEditRoster' => $preview === null,
            'avatarUpload' => ! $preview && Schema::hasTable('feature_flags') && FeatureFlag::enabled('avatar_upload'),
            'canDeleteAccount' => $request->user()->role === UserRole::User,
            'status' => $preview ? null : $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        abort_if(array_diff(array_keys($request->all()), ['name', 'email', 'current_password', '_method']) !== [], 403);
        [$user, $changed] = DB::transaction(function () use ($request): array {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $user->fill($request->safe()->only(['name', 'email']));
            $changed = $user->isDirty('email');
            if ($changed) {
                if (! Hash::check((string) $request->validated('current_password'), $user->password)) {
                    throw ValidationException::withMessages(['current_password' => 'Confirm your current password to change your email address.']);
                }
                $user->email_verified_at = null;
            }
            $fields = array_keys($user->getDirty());
            CredentialSecurity::save($user);
            if ($changed) {
                ActivityLogger::record($request, 'security', 'email.change', 'Recovery email changed', 'user', $user->id, [], ['email_changed' => true]);
            }
            if ($fields !== []) {
                ActivityLogger::record($request, 'profile', 'account.self_update', 'Informasi akun diperbarui', 'user', $user->id, [], ['changed_fields' => $fields]);
            }

            return [$user, $changed];
        });

        if ($changed) {
            CredentialSecurity::refreshCurrent($request, $user);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        abort_unless($request->user()->role === UserRole::User, 403);

        DB::transaction(function () use ($request): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->role === UserRole::User, 403);

            $profile = $user->playerProfile;
            $before = ['profile_id' => $profile?->id, 'status' => $profile?->status];
            $profile?->update(['status' => 'inactive']);
            ActivityLogger::record($request, 'accounts', 'self_delete', 'Member account deleted', 'user', $user->id, $before, [
                'profile_id' => $profile?->id,
                'status' => $profile?->status,
            ]);
            $user->delete();
        }, 3);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
