<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\RosterAvatar;
use App\Services\RosterData;
use App\Support\RolePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class PersonalRosterController extends Controller
{
    private const FIELDS = ['ign', 'province', 'city', 'primary_role', 'secondary_roles', 'is_vehicle_user', 'vehicle_specialties', 'publish_consent', 'consent_confirmed', 'avatar'];

    public static function projection(?PlayerProfile $profile): ?array
    {
        if (! $profile) {
            return null;
        }

        return $profile->only('ign', 'title', 'staff_division', 'status', 'pathway', 'publish_consent', 'province', 'city', 'primary_role', 'secondary_roles', 'is_vehicle_user', 'vehicle_specialties') + [
            'uid' => $profile->gameAccounts()->where('game_slug', 'delta-force')->value('account_uid'),
            'avatar_url' => RosterAvatar::publicUrl($profile->avatar_path) ? route('profile.avatar', ['v' => hash('sha256', $profile->avatar_path)]) : null,
            'placements' => $profile->placements()->with(['division:id,name', 'team:id,name'])->get()->map(fn ($placement) => [
                'division' => $placement->division->name,
                'team' => $placement->team->name,
                'slot' => $placement->slot,
                'squad_code' => $placement->squad_code,
            ])->all(),
        ];
    }

    public function avatar(Request $request)
    {
        abort_if(RolePreview::current($request) !== null, 403);

        $path = $request->user()->playerProfile?->avatar_path;
        abort_unless(RosterAvatar::publicUrl($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(Request $request, RosterData $rules, RosterAvatar $avatars)
    {
        abort_if(RolePreview::current($request) !== null, 403);
        abort_if(array_diff(array_keys($request->all()), self::FIELDS) !== [], 403);
        abort_if($request->hasFile('avatar') && ! FeatureFlag::enabled('avatar_upload'), 403);
        $freshAvatar = null;
        try {
            $old = DB::transaction(function () use ($request, $rules, $avatars, &$freshAvatar) {
                $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                $profile = $user->playerProfile()->lockForUpdate()->firstOrFail();
                $data = validator($rules->uploadFields($request->all()), [
                    'ign' => ['required', 'string', 'max:100', Rule::unique('player_profiles')->ignore($profile->id)],
                    'province' => ['nullable', 'string', 'max:100'],
                    'city' => ['nullable', 'string', 'max:100'],
                    'primary_role' => ['nullable', Rule::in(RosterData::CLASSES)],
                    'secondary_roles' => ['present', 'array', 'max:4'],
                    'secondary_roles.*' => ['distinct', Rule::in(RosterData::CLASSES)],
                    'is_vehicle_user' => ['required', 'boolean'],
                    'vehicle_specialties' => ['present', 'array', 'max:9'],
                    'vehicle_specialties.*' => ['distinct', Rule::in(RosterData::VEHICLES)],
                    'publish_consent' => ['required', 'boolean'],
                    'consent_confirmed' => ['sometimes', 'boolean'],
                    'avatar' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
                ])->validate();
                if (! $request->boolean('is_vehicle_user') && $data['vehicle_specialties'] !== []) {
                    throw ValidationException::withMessages(['vehicle_specialties' => 'Aktifkan spesialis kendaraan sebelum memilih kendaraan.']);
                }
                if ($request->boolean('publish_consent') && (! $profile->publish_consent || $data['ign'] !== $profile->ign || $request->hasFile('avatar')) && ! $request->boolean('consent_confirmed')) {
                    throw ValidationException::withMessages(['consent_confirmed' => 'Konfirmasi izin publikasi IGN dan foto terbaru.']);
                }
                $old = $profile->avatar_path;
                $before = ['publish_consent' => $profile->publish_consent];
                unset($data['avatar'], $data['consent_confirmed']);
                if ($request->hasFile('avatar')) {
                    $freshAvatar = $avatars->store($request->file('avatar'));
                    $data['avatar_path'] = $freshAvatar;
                }
                $profile->fill($data);
                $changed = array_keys($profile->getDirty());
                $profile->save();
                if ($changed !== []) {
                    ActivityLogger::record($request, 'profile', 'profile.self_update', 'Profil pribadi diperbarui', 'player_profile', $profile->id, $before, [
                        'publish_consent' => $profile->publish_consent,
                        'changed_fields' => $changed,
                    ]);
                }

                return $old;
            });
        } catch (Throwable $e) {
            $avatars->remove($freshAvatar);
            throw $e;
        }
        if ($freshAvatar) {
            $avatars->remove($old);
        }

        return to_route('profile.edit');
    }
}
