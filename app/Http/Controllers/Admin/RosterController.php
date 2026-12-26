<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\FeatureFlag;
use App\Models\PlayerProfile;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CredentialSecurity;
use App\Services\GovernanceRules;
use App\Services\RosterAvatar;
use App\Services\RosterData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class RosterController
{
    public function index(Request $request)
    {
        $tab = $request->query('tab');
        $tab = in_array($tab, ['teams', 'placement'], true) ? $tab : 'players';

        return Inertia::render('admin/Roster', [
            'activeTab' => $tab,
            'base' => '/management/roster',
            'capacities' => collect(['warfare', 'detonation', 'operation'])->mapWithKeys(fn ($slug) => [$slug => GovernanceRules::quota($slug)]),
            'profiles' => PlayerProfile::query()->rosterMembers()
                // Players waiting for a division lead the placement tab; casual members never need one.
                ->when($tab === 'placement', fn ($q) => $q->withExists('placements')->orderBy('placements_exists')
                    ->orderByRaw("CASE WHEN status = 'active' AND pathway <> 'casual' THEN 0 ELSE 1 END"))
                ->with(['user:id,name,email,username', 'placements', 'gameAccounts' => fn ($q) => $q->where('game_slug', 'delta-force')])->orderBy('ign')->paginate(20)->appends(['tab' => $tab]),
            'divisions' => Division::with(['teams' => fn ($query) => $query->select('id', 'division_id', 'name')->withCount([
                'placements as starters' => fn ($q) => $q->where('slot', 'starter'),
                'placements as substitutes' => fn ($q) => $q->where('slot', 'substitute'),
            ])])->get(['id', 'slug', 'name']),
            'accounts' => User::where('role', 'user')->whereDoesntHave('playerProfile')->orderBy('username')->get(['id', 'username']),
            'classes' => RosterData::CLASSES, 'vehicles' => RosterData::VEHICLES,
        ]);
    }

    public function store(Request $request, RosterData $data, RosterAvatar $avatars)
    {
        return $this->persist($request, new PlayerProfile, $data, $avatars);
    }

    public function update(Request $request, PlayerProfile $profile, RosterData $data, RosterAvatar $avatars)
    {
        return $this->persist($request, $profile, $data, $avatars);
    }

    private function persist(Request $request, PlayerProfile $profile, RosterData $rules, RosterAvatar $avatars)
    {
        $this->ensureMember($profile);
        abort_if($request->filled('role') && $request->input('role') !== 'user', 403);
        abort_if($request->filled('user_id') && in_array(User::find($request->integer('user_id'))?->role, [UserRole::Management, UserRole::Superadmin], true), 403);
        $request->validate(['user_id' => [$profile->user_id !== null ? 'prohibited' : 'nullable', 'integer', 'exists:users,id'], 'avatar' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'], 'title' => ['prohibited']]);
        $linked = $profile->exists ? $profile->user : null;
        $account = $request->input('user_id');
        $credentials = $this->credentials($request, $linked, (bool) $account);

        if ($account) {
            abort_unless(User::find($account)?->role === UserRole::User, 403);
            $request->validate(['user_id' => Rule::unique('player_profiles')]);
        }
        $data = $rules->validate($request->hasFile('avatar') ? $rules->uploadFields($request->all()) : $request->all(), $profile);
        abort_if($request->hasFile('avatar') && ! FeatureFlag::enabled('avatar_upload'), 403);
        $new = $request->hasFile('avatar') ? $avatars->store($request->file('avatar')) : null;
        try {
            $old = DB::transaction(function () use ($request, $profile, $account, $credentials, $rules, $data, $new) {
                $existing = $profile->exists;
                $expectedAccount = $profile->user_id;
                $profile = $existing ? PlayerProfile::query()->lockForUpdate()->findOrFail($profile->id) : new PlayerProfile;
                $this->ensureMember($profile, true);
                if ($profile->user_id !== $expectedAccount) {
                    throw ValidationException::withMessages(['user_id' => 'Tautan akun telah berubah. Muat ulang profil.']);
                }
                $user = $profile->user_id ? $profile->user()->lockForUpdate()->firstOrFail() : null;
                $before = $existing ? $rules->snapshot($profile) + ['account' => $user?->only('username', 'name', 'is_active')] : [];
                if ($account) {
                    $user = User::query()->lockForUpdate()->findOrFail($account);
                    abort_unless($user->role === UserRole::User, 403);
                    if ($user->playerProfile()->exists()) {
                        throw ValidationException::withMessages(['user_id' => 'Akun sudah memiliki profil.']);
                    }
                    $profile->user_id = $user->id;
                }
                if ($credentials) {
                    $user ??= new User;
                    $user->forceFill($credentials);
                    if ($user->isDirty('email')) {
                        $user->email_verified_at = null;
                    }
                    CredentialSecurity::save($user);
                    $profile->user_id = $user->id;
                }
                $old = $profile->avatar_path;
                $rules->save($profile, $new ? ['avatar_path' => $new] + $data : $data);
                ActivityLogger::record($request, 'roster', $existing ? 'update' : 'create', 'Perubahan profil roster', 'player_profile', $profile->id, $before, $rules->snapshot($profile) + ['account' => $user?->fresh()->only('username', 'name', 'is_active')]);

                return $old;
            }, 3);
        } catch (Throwable $e) {
            $avatars->remove($new);
            throw $e;
        }
        if ($new) {
            $avatars->remove($old);
        }

        return back();
    }

    public function destroy(Request $request, PlayerProfile $profile, RosterData $data, RosterAvatar $avatars)
    {
        $path = DB::transaction(function () use ($request, $profile, $data) {
            $profile = PlayerProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $this->ensureMember($profile, true);
            $user = $profile->user;
            $before = $data->snapshot($profile) + ['account' => $user?->only('username', 'name', 'is_active')];
            $profile->delete();
            $user?->delete();
            ActivityLogger::record($request, 'roster', 'delete', 'Profil roster dihapus', 'player_profile', $profile->id, $before, []);

            return $profile->avatar_path;
        });
        $avatars->remove($path);

        return back();
    }

    public function team(Request $request)
    {
        $data = $request->validate(['division_id' => ['required', 'exists:divisions,id'], 'name' => ['required', 'string', 'max:100', Rule::unique('teams')->where('division_id', $request->integer('division_id'))]]);
        DB::transaction(function () use ($request, $data) {
            $team = Team::create($data);
            ActivityLogger::record($request, 'roster', 'team.create', 'Tim dibuat', 'team', $team->id, [], $data);
        });

        return back();
    }

    private function credentials(Request $request, ?User $user, bool $attach): array
    {
        if (! $request->hasAny(['username', 'name', 'email', 'password'])) {
            return [];
        }
        if ($attach) {
            throw ValidationException::withMessages(['username' => 'Pilih akun lama atau isi data akun baru, bukan keduanya.']);
        }
        foreach (['username', 'email'] as $key) {
            if (is_string($request->input($key))) {
                $request->merge([$key => strtolower(trim($request->input($key)))]);
            }
        }
        $required = $user ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'required', 'string', 'max:100'], 'username' => [$required, 'required', 'alpha_dash:ascii', 'max:64', 'not_in:irzell', Rule::unique('users')->ignore($user?->id)],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'password' => [$required, 'required', 'confirmed', Password::defaults()],
        ]);
    }

    public function updateTeam(Request $request, Team $team)
    {
        DB::transaction(function () use ($request, $team) {
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            $data = $request->validate(['division_id' => ['prohibited'], 'name' => ['required', 'string', 'max:100', Rule::unique('teams')->where('division_id', $team->division_id)->ignore($team->id)]]);
            $before = $team->only('name', 'division_id');
            $team->update($data);
            ActivityLogger::record($request, 'roster', 'team.update', 'Tim diperbarui', 'team', $team->id, $before, $team->only('name', 'division_id'));
        });

        return back();
    }

    public function destroyTeam(Request $request, Team $team)
    {
        DB::transaction(function () use ($request, $team) {
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if ($team->placements()->exists()) {
                throw ValidationException::withMessages(['team' => 'Kosongkan penempatan tim sebelum menghapus.']);
            }
            if (Schema::hasTable('scrim_matches') && $team->scrimMatches()->exists()) {
                throw ValidationException::withMessages(['team' => 'Tim yang terhubung dengan Scrim tidak dapat dihapus.']);
            }
            $before = $team->only('name', 'division_id');
            $team->delete();
            ActivityLogger::record($request, 'roster', 'team.delete', 'Tim dihapus', 'team', $team->id, $before, []);
        });

        return back();
    }

    private function ensureMember(PlayerProfile $profile, bool $lock = false): void
    {
        abort_if($profile->official_staff_key !== null, 403);
        if ($profile->user_id !== null) {
            $user = $lock ? $profile->user()->lockForUpdate()->first() : $profile->user;
            abort_unless($user?->role === UserRole::User, 403);
        }
    }
}
