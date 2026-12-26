<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimContact;
use App\Models\ScrimGame;
use App\Models\ScrimMap;
use App\Models\ScrimMatch;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ScrimBuilder
{
    /** Unscheduled matches only; scheduling stays with CalendarProjectionEngine. */
    private const STATUSES = ['BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED'];

    private const INPUTS = [
        'version', 'division_id', 'team_id', 'opponent', 'status',
        'open_room_at', 'ends_at', 'series_kind', 'series_count', 'games',
        'negotiation_notes', 'contacts', '_method',
    ];

    /** Management-private contacts; channel is a contact channel, not a Discord surface. */
    private const CHANNELS = ['whatsapp', 'telegram', 'phone', 'email', 'other'];

    private const SIDES = ['attack', 'defend'];

    public function store(Request $request): ScrimMatch
    {
        return $this->save($request, null);
    }

    public function update(Request $request, int $matchId): ScrimMatch
    {
        return $this->save($request, $matchId);
    }

    public function props(?ScrimMatch $match = null): array
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim belum dijalankan.');

        return [
            'divisions' => Division::query()
                ->whereIn('slug', DiscordDestinations::SLUGS)
                ->orderBy('name')->get(['id', 'slug', 'name'])
                ->map(fn (Division $division): array => [
                    'id' => (int) $division->id,
                    'slug' => (string) $division->slug,
                    'name' => (string) $division->name,
                ])->all(),
            'teams' => Team::query()->orderBy('name')->get(['id', 'division_id', 'name'])
                ->map(fn (Team $team): array => [
                    'id' => (int) $team->id,
                    'division_id' => (int) $team->division_id,
                    'name' => (string) $team->name,
                ])->all(),
            'maps' => ScrimMap::query()->where('is_active', true)->orderBy('name')
                ->get(['id', 'division_id', 'slug', 'name'])
                ->map(fn (ScrimMap $map): array => [
                    'id' => (int) $map->id,
                    'division_id' => (int) $map->division_id,
                    'slug' => (string) $map->slug,
                    'name' => (string) $map->name,
                ])->all(),
            'startIntervalMinutes' => ScrimTiming::interval($match),
            'statuses' => self::STATUSES,
            'series' => ['fixed', 'bo'],
            'match' => $match === null ? null : [
                'id' => (int) $match->id,
                'version' => (int) $match->version,
                'status' => (string) $match->status,
                'division_id' => (int) $match->division_id,
                'team_id' => $match->team_id === null ? null : (int) $match->team_id,
                'opponent' => $match->opponent,
                'series_kind' => (string) ($match->series_kind ?? 'fixed'),
                'series_count' => (int) ($match->series_count ?? 1),
                'negotiation_notes' => $match->negotiation_notes,
                'open_room_at' => $match->open_room_at?->copy()->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
                'ends_at' => $match->scheduled_ends_at?->copy()->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
                'games' => $match->games()->orderBy('game_number')->get()
                    ->map(fn (ScrimGame $game): array => [
                        'game_number' => (int) $game->game_number,
                        'scrim_map_id' => $game->scrim_map_id === null ? null : (int) $game->scrim_map_id,
                        'side' => $game->side,
                    ])->all(),
                'contacts' => $match->contacts()->orderBy('position')->get()
                    ->map(fn (ScrimContact $contact): array => [
                        'position' => (int) $contact->position,
                        'channel' => (string) $contact->channel,
                        'label' => $contact->label,
                        'value' => (string) $contact->value,
                    ])->all(),
            ],
            'boardUrl' => route('management.scrims.index'),
            'storeUrl' => route('management.scrims.store'),
            'updateUrlTemplate' => route('management.scrims.update', ['match' => 0]),
        ];
    }

    private function save(Request $request, ?int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim dan kalender belum dijalankan.');
        abort_if(array_diff(array_keys($request->all()), self::INPUTS) !== [], 403);

        $data = $request->validate($this->rules($matchId !== null));

        $openRoom = $data['open_room_at'] ?? null;
        $endsAt = $data['ends_at'] ?? null;
        $openRoomUtc = $openRoom === null ? null : CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $openRoom, CalendarEvent::TIMEZONE)->utc();
        $endsAtUtc = $endsAt === null ? null : CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $endsAt, CalendarEvent::TIMEZONE)->utc();
        if ($openRoomUtc !== null && $endsAtUtc !== null && $endsAtUtc->greaterThan($openRoomUtc->addDays(7))) {
            throw ValidationException::withMessages(['ends_at' => 'Durasi kegiatan maksimal 7 hari.']);
        }

        return DB::transaction(function () use ($request, $matchId, $data, $openRoomUtc, $endsAtUtc): ScrimMatch {
            $match = $matchId === null ? null : ScrimMatch::query()->lockForUpdate()->findOrFail($matchId);
            Gate::authorize($match === null ? 'create' : 'update', $match ?? ScrimMatch::class);

            if ($match !== null) {
                if ($match->version !== (int) $data['version']) {
                    throw ValidationException::withMessages(['version' => 'Scrim telah diubah. Muat ulang sebelum menyimpan.']);
                }
                // Linked matches are owned by Calendar V1 + the projection engine.
                if ($match->calendar_event_id !== null || ! in_array($match->status, self::STATUSES, true)) {
                    throw ValidationException::withMessages(['status' => 'Scrim terjadwal tidak dapat diubah lewat builder.']);
                }
            }

            $division = Division::query()->lockForUpdate()->findOrFail((int) $data['division_id']);
            if (! in_array($division->slug, DiscordDestinations::SLUGS, true)) {
                throw ValidationException::withMessages(['division_id' => 'Scrim wajib memilih divisi yang didukung.']);
            }

            $teamId = $data['team_id'] ?? null;
            if ($teamId !== null) {
                $team = Team::query()->lockForUpdate()->find((int) $teamId);
                if (! $team || (int) $team->division_id !== (int) $division->id) {
                    throw ValidationException::withMessages(['team_id' => 'Tim harus berada dalam divisi scrim.']);
                }
            }

            $minutes = ScrimTiming::interval($match);
            if ($openRoomUtc && $endsAtUtc) {
                ScrimTiming::validate($openRoomUtc, $endsAtUtc, $minutes, $match?->start_game_override_at);
            }
            $attributes = [
                'start_interval_minutes' => $openRoomUtc ? $minutes : null,
                'rsvp_deadline' => $openRoomUtc ? ($match?->rsvp_deadline ?? GovernanceRules::deadline()) : null,
                'division_id' => $division->id,
                'team_id' => $teamId === null ? null : (int) $teamId,
                'status' => $data['status'],
                'opponent' => $data['opponent'] ?? null,
                'series_kind' => $data['series_kind'],
                'series_count' => (int) $data['series_count'],
                'negotiation_notes' => $data['negotiation_notes'] ?? null,
                'open_room_at' => $openRoomUtc,
                'scheduled_ends_at' => $endsAtUtc,
            ];

            if ($match === null) {
                $attributes['version'] = 1;
                $match = new ScrimMatch;
                $match->forceFill($attributes)->save();
            } else {
                $attributes['version'] = $match->version + 1;
                $match->forceFill($attributes)->save();
            }

            $this->syncGames($match, $division->id, $data['games'] ?? []);
            $this->syncContacts($match, $division->id, $data['contacts'] ?? []);

            ActivityLogger::record($request, 'scrim', $matchId === null ? 'scrim.build' : 'scrim.rebuild',
                'Scrim disusun', 'scrim_match', (int) $match->id, [],
                ['division_id' => (int) $division->id, 'team_id' => $teamId === null ? null : (int) $teamId,
                    'status' => $data['status'], 'series_kind' => $data['series_kind'],
                    'series_count' => (int) $data['series_count'], 'version' => (int) $match->version,
                    'game_count' => count($data['games'] ?? []), 'contact_count' => count($data['contacts'] ?? [])]);

            return $match->fresh(['games', 'division', 'team']);
        });
    }

    /** Draft games belong to an unscheduled match; completed history is never touched. */
    private function syncGames(ScrimMatch $match, int $divisionId, array $games): void
    {
        $existing = $match->games()->orderBy('game_number')->get()->keyBy('game_number');
        $sent = [];
        foreach ($games as $game) {
            $number = (int) $game['game_number'];
            $sent[$number] = true;
            $attributes = [
                'scrim_match_id' => $match->id,
                'division_id' => $divisionId,
                'scrim_map_id' => $game['scrim_map_id'] ?? null,
                'game_number' => $number,
                'side' => $game['side'] ?? null,
                'status' => 'pending',
                'version' => 1,
            ];
            $current = $existing->get($number);
            if ($current === null) {
                ScrimGame::query()->create($attributes);
            } elseif ((int) $current->scrim_map_id !== (int) ($game['scrim_map_id'] ?? 0) || $current->side !== ($game['side'] ?? null)) {
                $current->forceFill(['scrim_map_id' => $attributes['scrim_map_id'], 'side' => $attributes['side']])->save();
            }
        }
        foreach ($existing as $number => $game) {
            if (! isset($sent[$number])) {
                $game->delete();
            }
        }
    }

    /**
     * Contacts are draft metadata owned by the builder: the submitted list replaces
     * the stored one, and the encrypted value never leaves the management surface.
     */
    private function syncContacts(ScrimMatch $match, int $divisionId, array $contacts): void
    {
        $match->contacts()->delete();
        foreach (array_values($contacts) as $index => $contact) {
            ScrimContact::query()->create([
                'scrim_match_id' => $match->id,
                'division_id' => $divisionId,
                'position' => $index + 1,
                'channel' => $contact['channel'],
                'label' => $contact['label'] ?? null,
                'value' => $contact['value'],
            ]);
        }
    }

    private function rules(bool $updating): array
    {
        return array_filter([
            'version' => $updating ? ['required', 'integer', 'min:1'] : null,
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
            'team_id' => ['nullable', 'integer'],
            'opponent' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'string', 'in:'.implode(',', self::STATUSES)],
            'open_room_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'ends_at' => ['nullable', 'required_with:open_room_at', 'date_format:Y-m-d\TH:i', 'after:open_room_at', 'before:2100-01-01'],
            'series_kind' => ['required', 'string', 'in:fixed,bo'],
            'series_count' => ['required', 'integer', 'min:1', 'max:9', function (string $attribute, mixed $value, \Closure $fail) {
                if (request()->input('series_kind') === 'bo' && (int) $value % 2 === 0) {
                    $fail('Best-of harus ganjil.');
                }
            }],
            'negotiation_notes' => ['nullable', 'string', 'max:2000'],
            'contacts' => ['nullable', 'array', 'max:6'],
            'contacts.*.channel' => ['required', 'string', 'in:'.implode(',', self::CHANNELS)],
            'contacts.*.label' => ['nullable', 'string', 'max:80'],
            'contacts.*.value' => ['required', 'string', 'max:120'],
            'games' => ['nullable', 'array', 'max:9'],
            'games.*.game_number' => ['required', 'integer', 'min:1', 'max:9', 'distinct'],
            'games.*.side' => ['nullable', 'string', 'in:'.implode(',', self::SIDES)],
            'games.*.scrim_map_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value === null) {
                    return;
                }
                $map = ScrimMap::query()->find((int) $value);
                if (! $map || (int) $map->division_id !== request()->integer('division_id')) {
                    $fail('Peta harus aktif untuk divisi scrim yang dipilih.');
                }
            }],
        ], fn ($rule) => $rule !== null);
    }

    private function available(): bool
    {
        return Schema::hasTable('scrim_matches')
            && Schema::hasColumns('scrim_matches', ['start_interval_minutes', 'rsvp_deadline', 'division_id', 'team_id', 'calendar_event_id', 'status', 'version', 'opponent', 'open_room_at', 'scheduled_ends_at', 'series_kind', 'series_count', 'negotiation_notes'])
            && Schema::hasTable('scrim_games')
            && Schema::hasColumns('scrim_games', ['side'])
            && Schema::hasTable('scrim_contacts')
            && Schema::hasTable('scrim_maps')
            && Schema::hasTable('divisions');
    }
}
