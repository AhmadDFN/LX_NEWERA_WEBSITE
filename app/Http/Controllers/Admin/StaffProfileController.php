<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\FeatureFlag;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\RosterAvatar;
use App\Services\RosterData;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class StaffProfileController
{
    private const FIELDS = ['ign', 'title', 'staff_division', 'staff_display_order', 'pathway', 'publish_consent', 'placements', 'avatar', 'consent_confirmed'];

    public function index()
    {
        abort_unless(Schema::hasColumn('player_profiles', 'official_staff_key'), 503);

        return Inertia::render('admin/StaffProfiles', [
            'profiles' => PlayerProfile::query()
                ->where(fn ($q) => $q->whereNull('official_staff_key')->orWhere('official_staff_key', '!=', 'irzell'))
                ->where(fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', 'management'))
                    ->orWhere(fn ($p) => $p->whereNull('user_id')->whereNotNull('official_staff_key')))
                ->with('placements:player_profile_id,division_id,team_id,slot,squad_code')
                ->orderByRaw('staff_display_order IS NULL')->orderBy('staff_display_order')->orderBy('ign')
                ->get(['id', 'ign', 'title', 'staff_division', 'staff_display_order', 'pathway', 'publish_consent'])
                ->map(fn (PlayerProfile $profile) => $profile->only('id', 'ign', 'title', 'staff_division', 'staff_display_order', 'pathway', 'publish_consent', 'placements')),
            'options' => [
                'divisions' => Division::with('teams:id,division_id,name')->get(['id', 'slug', 'name']),
                'classes' => RosterData::CLASSES, 'vehicles' => RosterData::VEHICLES,
            ],
        ]);
    }

    public function update(Request $request, PlayerProfile $profile, RosterData $rules, RosterAvatar $avatars)
    {
        abort_unless(Schema::hasColumn('player_profiles', 'official_staff_key'), 503);
        abort_if(array_diff(array_keys($request->all()), self::FIELDS) !== [], 403);
        $metadata = $request->validate([
            'avatar' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'pathway' => ['required', 'in:competitive,casual'],
            'staff_division' => ['sometimes', 'nullable', 'string', 'max:100'],
            'staff_display_order' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:65535'],
            'publish_consent' => ['required', 'boolean'],
            'consent_confirmed' => ['sometimes', 'boolean'],
        ]);
        abort_if($request->hasFile('avatar') && ! FeatureFlag::enabled('avatar_upload'), 403);
        $freshAvatar = null;
        try {
            $old = DB::transaction(function () use ($request, $profile, $rules, $avatars, $metadata, &$freshAvatar) {
                $linked = $profile->user_id === null ? null : User::query()->lockForUpdate()->find($profile->user_id);
                $current = PlayerProfile::query()->lockForUpdate()->findOrFail($profile->id);
                abort_if($current->user_id !== $profile->user_id, 409);
                abort_if(strtolower((string) $current->official_staff_key) === 'irzell', 403);
                abort_unless($current->user_id === null ? $current->official_staff_key !== null : $linked?->role === UserRole::Management, 403);
                $input = $rules->uploadFields(Arr::only($request->all(), self::FIELDS));
                $data = $rules->validate($input + ['status' => $current->status], $current);
                unset($data['status']);
                if ($request->boolean('publish_consent') && (! $current->publish_consent || $data['ign'] !== $current->ign || $request->hasFile('avatar')) && ! $request->boolean('consent_confirmed')) {
                    throw ValidationException::withMessages(['consent_confirmed' => 'Konfirmasi persetujuan pemilik profil untuk IGN dan foto ini.']);
                }
                $before = $this->snapshot($current);
                $old = $current->avatar_path;
                if ($request->hasFile('avatar')) {
                    $freshAvatar = $avatars->store($request->file('avatar'));
                    $data['avatar_path'] = $freshAvatar;
                }
                $rules->save($current, $data + Arr::only($metadata, ['staff_division', 'staff_display_order']));
                ActivityLogger::record($request, 'staff', 'profile.delegated_update', 'Profil pengurus diperbarui melalui management', 'player_profile', $current->id, $before, $this->snapshot($current) + ['consent_confirmed' => $request->boolean('consent_confirmed')]);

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

    private function snapshot(PlayerProfile $profile): array
    {
        return $profile->only('ign', 'title', 'staff_division', 'staff_display_order', 'pathway', 'publish_consent', 'avatar_path') + [
            'placements' => $profile->placements()->get(['division_id', 'team_id', 'slot', 'squad_code'])->toArray(),
        ];
    }
}
