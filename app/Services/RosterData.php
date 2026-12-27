<?php

namespace App\Services;

use App\Models\PlayerProfile;
use App\Models\Team;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RosterData
{
    public const CLASSES = ['Assault', 'Engineer', 'Medic', 'Recon'];

    public const VEHICLES = ['Lav G', 'Lav AA', 'FSV', 'MBT', 'LT', 'Amfiby', 'Assault Boat', 'Jet', 'Helicopter'];

    public const PATHWAYS = ['competitive', 'trial', 'casual'];

    public function uploadFields(array $input): array
    {
        foreach (['placements', 'placement_divisions', 'secondary_roles', 'vehicle_specialties'] as $key) {
            if (is_string($input[$key] ?? null)) {
                $input[$key] = json_decode($input[$key], true, 16) ?? $input[$key];
            }
        }

        return $input;
    }

    public function validate(array $input, ?PlayerProfile $profile = null): array
    {
        $ign = is_string($input['ign'] ?? null) ? trim($input['ign']) : ($input['ign'] ?? null);
        $input['ign'] = $ign;
        $validator = Validator::make($input, [
            'ign' => ['required', 'string', 'max:100', Rule::unique('player_profiles')->ignore($profile?->id)],
            'pathway' => ['required', Rule::in(self::PATHWAYS)], 'status' => ['required', 'in:active,inactive'],
            'title' => ['nullable', 'string', 'max:100'], 'province' => ['nullable', 'string', 'max:100'], 'city' => ['nullable', 'string', 'max:100'], 'is_ladies' => ['sometimes', 'boolean'],
            'publish_consent' => ['sometimes', 'boolean'], 'primary_role' => ['nullable', Rule::in(self::CLASSES)],
            'secondary_roles' => ['sometimes', 'array', 'max:4'], 'secondary_roles.*' => ['distinct', Rule::in(self::CLASSES)],
            'is_vehicle_user' => ['sometimes', 'boolean'], 'vehicle_specialties' => ['sometimes', 'array', 'max:9'],
            'vehicle_specialties.*' => ['distinct', Rule::in(self::VEHICLES)],
            'account_uid' => ['nullable', 'string', 'max:100', Rule::unique('player_game_accounts', 'account_uid')->where('game_slug', 'delta-force')->ignore($profile?->id, 'player_profile_id')],
            'placement_divisions' => ['sometimes', 'array', 'max:3'], 'placement_divisions.*' => ['integer'],
            'placements' => ['sometimes', 'array', 'max:3'], 'placements.*' => ['array:division_id,team_id,slot,squad_code'],
            'placements.*.division_id' => ['required', 'integer', 'distinct', 'exists:divisions,id'],
            'placements.*.team_id' => ['required', 'integer', 'exists:teams,id'],
            'placements.*.slot' => ['required', 'in:starter,substitute'], 'placements.*.squad_code' => ['nullable', 'string', 'max:32'],
        ]);
        $data = $validator->validate();
        if (! empty($data['vehicle_specialties']) && empty($data['is_vehicle_user'])) {
            throw ValidationException::withMessages(['vehicle_specialties' => 'Aktifkan spesialis kendaraan sebelum memilih kendaraan.']);
        }
        if (isset($data['placement_divisions']) && array_diff(array_column($data['placements'] ?? [], 'division_id'), $data['placement_divisions'])) {
            throw ValidationException::withMessages(['placements' => 'Penempatan di luar divisi yang diubah.']);
        }
        foreach ($data['placements'] ?? [] as $i => $row) {
            $team = Team::findOrFail($row['team_id']);
            if ((int) $team->division_id !== (int) $row['division_id']) {
                throw ValidationException::withMessages(["placements.$i.team_id" => 'Tim tidak berada pada divisi ini.']);
            }
            if (filled($row['squad_code'] ?? null) && $team->division->slug !== 'warfare') {
                throw ValidationException::withMessages(["placements.$i.squad_code" => 'Kode skuad hanya untuk Warfare.']);
            }
        }

        return $data;
    }

    /**
     * Caller owns the database transaction. `placements` replaces every division, or only those in
     * `placement_divisions`, so an old panel cannot undo a move it never showed.
     */
    public function save(PlayerProfile $profile, array $data): PlayerProfile
    {
        $placements = $data['placements'] ?? null;
        $touched = $data['placement_divisions'] ?? null;
        $uid = $data['account_uid'] ?? null;
        $hasUid = array_key_exists('account_uid', $data);
        unset($data['placements'], $data['placement_divisions'], $data['account_uid']);
        $profile->fill($data)->save();
        if ($placements !== null) {
            $profile->placements()->whereNotIn('division_id', array_column($placements, 'division_id'))
                ->when($touched !== null, fn ($query) => $query->whereIn('division_id', $touched))->delete();
            foreach ($placements as $i => $row) {
                $team = Team::query()->lockForUpdate()->find($row['team_id']);
                if (! $team) {
                    throw ValidationException::withMessages(["placements.$i.team_id" => 'Tim sudah tidak tersedia.']);
                }
                $quota = GovernanceRules::quota($team->division->slug);
                $members = $team->placements()->lockForUpdate()->get(['player_profile_id', 'slot']);
                $previous = $members->firstWhere('player_profile_id', $profile->id)?->slot;
                $counts = $members->countBy('slot')->all();
                if (self::blocksPlacement($counts, $quota, $row['slot'], $previous)) {
                    throw ValidationException::withMessages(["placements.$i.slot" => 'Slot penuh atau tim melebihi kuota. Pilih tim lain atau kurangi penempatan.']);
                }
                $profile->placements()->updateOrCreate(['division_id' => $row['division_id']], ['squad_code' => $row['squad_code'] ?? null] + $row);
            }
        }
        if ($hasUid) {
            if ($uid === null || $uid === '') {
                $profile->gameAccounts()->where('game_slug', 'delta-force')->delete();
            } else {
                try {
                    $profile->gameAccounts()->updateOrCreate(['game_slug' => 'delta-force'], ['account_uid' => $uid]);
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages(['account_uid' => 'UID sudah terdaftar untuk game ini.']);
                }
            }
        }

        return $profile;
    }

    public static function capacity(string $slug, string $slot): int
    {
        return GovernanceRules::quota($slug)[$slot];
    }

    public static function blocksPlacement(array $counts, array $quota, string $slot, ?string $previous = null): bool
    {
        if ($previous === $slot) {
            return false;
        }
        if (($counts[$slot] ?? 0) >= $quota[$slot]) {
            return true;
        }
        foreach ($quota as $type => $limit) {
            if ($previous === null && ($counts[$type] ?? 0) > $limit) {
                return true;
            }
        }

        return false;
    }

    public function snapshot(PlayerProfile $profile): array
    {
        return $profile->only('ign', 'status', 'pathway', 'publish_consent', 'primary_role', 'secondary_roles', 'is_vehicle_user', 'vehicle_specialties', 'avatar_path', 'title', 'province', 'city', 'is_ladies', 'staff_division', 'staff_display_order') + [
            'account_uid' => $profile->gameAccounts()->where('game_slug', 'delta-force')->value('account_uid'),
            'placements' => $profile->placements()->get(['division_id', 'team_id', 'slot', 'squad_code'])->toArray(),
        ];
    }
}
