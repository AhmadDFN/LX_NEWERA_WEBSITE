<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CalendarProjectionEngine
{
    private const INPUTS = ['version', 'timezone', 'open_room_at', 'ends_at', 'start_game_at', 'override_reason'];

    public function schedule(Request $request, int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim dan kalender belum dijalankan.');
        abort_if(array_diff(array_keys($request->all()), self::INPUTS) !== [], 403);

        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'timezone' => ['required', 'string', 'in:Asia/Jakarta'],
            'open_room_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'start_game_at' => ['sometimes', 'nullable', 'date_format:Y-m-d\\TH:i', 'after_or_equal:open_room_at', 'before:ends_at'],
            'override_reason' => ['nullable', 'string', 'max:200'],
            'ends_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after:open_room_at', 'before:2100-01-01'],
        ]);

        return $this->scheduleValidated($request, $matchId, $data);
    }

    public function scheduleValidated(Request $request, int $matchId, array $data): ScrimMatch
    {
        $openRoom = CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $data['open_room_at'], CalendarEvent::TIMEZONE)->utc();
        $endsAt = CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $data['ends_at'], CalendarEvent::TIMEZONE)->utc();
        if ($endsAt->greaterThan($openRoom->addDays(7))) {
            throw ValidationException::withMessages(['ends_at' => 'Durasi kegiatan maksimal 7 hari.']);
        }

        return DB::transaction(function () use ($request, $matchId, $data, $openRoom, $endsAt): ScrimMatch {
            $match = ScrimMatch::query()->lockForUpdate()->findOrFail($matchId);
            Gate::authorize('update', $match);

            if ($match->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'Scrim telah diubah. Muat ulang sebelum menyimpan.']);
            }
            if (! in_array($match->status, ['BOOKING', 'PENDING', 'CONFIRMED'], true)) {
                throw ValidationException::withMessages(['status' => 'Hanya booking, pengajuan atau scrim terkonfirmasi yang dapat dijadwalkan.']);
            }

            if ($match->series_kind === 'zenaf' && isset($data['start_game_at'])) {
                throw ValidationException::withMessages(['start_game_at' => 'Jam mulai OPS mengikuti jadwal Zenaf.']);
            }

            $previous = $match->start_game_override_at;
            $override = array_key_exists('start_game_at', $data)
                ? ($data['start_game_at'] === null ? null : CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $data['start_game_at'], CalendarEvent::TIMEZONE)->utc())
                : $previous;
            $minutes = ScrimTiming::interval($match);
            ScrimTiming::validate($openRoom, $endsAt, $minutes, $override);
            $changed = $previous?->getTimestamp() !== $override?->getTimestamp();
            if ($changed && blank($data['override_reason'] ?? null)) {
                throw ValidationException::withMessages(['override_reason' => 'Isi alasan perubahan Start Game.']);
            }
            $oldStart = ScrimTiming::start($match)?->toISOString();
            $division = Division::query()->lockForUpdate()->find($match->division_id);
            if (! $division || ! in_array($division->slug, DiscordDestinations::SLUGS, true)) {
                throw ValidationException::withMessages(['division_id' => 'Scrim wajib memilih divisi yang didukung.']);
            }

            if ($match->team_id !== null) {
                $team = Team::query()->lockForUpdate()->find($match->team_id);
                if (! $team || (int) $team->division_id !== (int) $match->division_id) {
                    throw ValidationException::withMessages(['team_id' => 'Tim harus berada dalam divisi scrim.']);
                }

                $overlap = ScrimMatch::query()
                    ->where('team_id', $team->id)
                    ->whereNotNull('calendar_event_id')
                    ->whereIn('status', ['BOOKING', 'PENDING', 'CONFIRMED', 'LIVE'])
                    ->where('id', '<>', $match->id)
                    ->where('open_room_at', '<', $endsAt)
                    ->where('scheduled_ends_at', '>', $openRoom)
                    // Use a current read after the team lock; MySQL repeatable-read snapshots
                    // can otherwise miss a schedule committed while this transaction waited.
                    ->lockForUpdate()
                    ->exists();
                if ($overlap) {
                    throw ValidationException::withMessages(['open_room_at' => 'Tim sudah memiliki scrim pada rentang waktu tersebut.']);
                }
            }

            $event = $match->calendar_event_id === null
                ? null
                : CalendarEvent::query()->lockForUpdate()->findOrFail($match->calendar_event_id);
            $before = $event ? $this->audit($event) : [];
            $eventStatus = $match->status === 'CONFIRMED' ? 'confirmed' : 'tentative';
            $attributes = [
                'title' => $match->series_kind === 'zenaf' ? 'Scrim · Zenaf' : mb_substr('Scrim · '.($match->opponent ?: 'Opponent'), 0, 120, 'UTF-8'),
                'category' => 'scrim',
                'division_id' => $match->division_id,
                'team_id' => $match->team_id,
                'opponent' => $match->opponent,
                'starts_at' => $openRoom,
                'ends_at' => $endsAt,
                'status' => $eventStatus,
                'version' => $event ? $event->version + 1 : 1,
            ];
            if ($event === null) {
                $attributes['created_by'] = $request->user()->id;
                $event = CalendarEvent::query()->create($attributes);
            } else {
                $event->fill($attributes)->save();
            }

            $match->forceFill([
                'calendar_event_id' => $event->id,
                'open_room_at' => $openRoom,
                'scheduled_ends_at' => $endsAt,
                'start_game_override_at' => $override,
                'start_interval_minutes' => $minutes,
                'rsvp_deadline' => $match->rsvp_deadline ?? GovernanceRules::deadline(),
                'version' => $match->version + 1,
            ])->save();

            ActivityLogger::record($request, 'scrim', $before === [] ? 'scrim.schedule' : 'scrim.reschedule', 'Scrim dijadwalkan', 'scrim_match', $match->id,
                $before,
                ['calendar_event_id' => $event->id, 'division_id' => $match->division_id, 'team_id' => $match->team_id,
                    'open_room_at' => $openRoom->toISOString(), 'ends_at' => $endsAt->toISOString(), 'status' => $match->status]);

            if ($changed) {
                ActivityLogger::record($request, 'scrim', 'scrim.start_game_override', 'Start Game diubah', 'scrim_match', $match->id,
                    ['start_game_at' => $oldStart, 'manual' => $previous !== null],
                    ['start_game_at' => ScrimTiming::start($match)->toISOString(), 'manual' => $override !== null, 'reason' => $data['override_reason']]);
            }

            return $match->fresh(['calendarEvent']);
        });
    }

    public function overrideStart(Request $request, int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503);
        abort_if(array_diff(array_keys($request->all()), ['version', 'timezone', 'start_game_at', 'override_reason']) !== [], 403);
        $request->validate(['start_game_at' => ['present'], 'override_reason' => ['required', 'string', 'max:200']]);

        return DB::transaction(function () use ($request, $matchId): ScrimMatch {
            $match = ScrimMatch::query()->lockForUpdate()->findOrFail($matchId);
            Gate::authorize('update', $match);
            if (! $match->calendar_event_id || ! $match->open_room_at || ! $match->scheduled_ends_at) {
                throw ValidationException::withMessages(['status' => 'Jadwalkan scrim terlebih dahulu.']);
            }
            $schedule = clone $request;
            $schedule->merge([
                'open_room_at' => $match->open_room_at->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
                'ends_at' => $match->scheduled_ends_at->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
            ]);

            return $this->schedule($schedule, $matchId);
        });
    }

    public function cancel(Request $request, int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim dan kalender belum dijalankan.');
        abort_if(array_diff(array_keys($request->all()), ['version']) !== [], 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);

        return DB::transaction(function () use ($request, $matchId, $data): ScrimMatch {
            $match = ScrimMatch::query()->lockForUpdate()->findOrFail($matchId);
            Gate::authorize('update', $match);
            if ($match->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'Scrim telah diubah. Muat ulang sebelum menyimpan.']);
            }
            if (! in_array($match->status, ['BOOKING', 'PENDING', 'CONFIRMED', 'LIVE'], true) || $match->calendar_event_id === null) {
                throw ValidationException::withMessages(['status' => 'Hanya scrim terjadwal yang dapat dibatalkan.']);
            }

            $event = CalendarEvent::query()->lockForUpdate()->findOrFail($match->calendar_event_id);
            $before = $this->audit($event);
            $event->forceFill(['status' => 'cancelled', 'version' => $event->version + 1])->save();
            $match->forceFill(['status' => 'CANCELLED', 'version' => $match->version + 1])->save();
            ActivityLogger::record($request, 'scrim', 'scrim.cancel', 'Scrim dibatalkan', 'scrim_match', $match->id,
                $before,
                ['calendar_event_id' => $event->id, 'status' => 'CANCELLED']);

            return $match->fresh(['calendarEvent']);
        });
    }

    /** Closes a negotiation that never reached the calendar. */
    public function decline(Request $request, int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim dan kalender belum dijalankan.');
        abort_if(array_diff(array_keys($request->all()), ['version', 'reason']) !== [], 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:200']]);

        return DB::transaction(function () use ($request, $matchId, $data): ScrimMatch {
            $match = $this->locked($matchId, (int) $data['version']);
            if ($match->calendar_event_id !== null || ! in_array($match->status, ['BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED'], true)) {
                throw ValidationException::withMessages(['status' => 'Hanya scrim yang belum dijadwalkan yang dapat ditutup.']);
            }

            $before = $match->only('status');
            $match->forceFill(['status' => 'DECLINED', 'version' => $match->version + 1])->save();
            ActivityLogger::record($request, 'scrim', 'scrim.decline', 'Negosiasi ditutup', 'scrim_match', $match->id,
                $before, ['status' => 'DECLINED', 'reason' => $data['reason']]);

            return $match;
        });
    }

    /** Confirm a submitted match from its schedule. */
    public function confirm(Request $request, int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim dan kalender belum dijalankan.');
        abort_if(array_diff(array_keys($request->all()), ['version']) !== [], 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);

        return DB::transaction(function () use ($request, $matchId, $data): ScrimMatch {
            $match = $this->locked($matchId, (int) $data['version']);
            $event = $match->calendarEvent()->lockForUpdate()->first();
            if ($match->status !== 'PENDING' || $event?->status !== 'tentative') {
                throw ValidationException::withMessages(['status' => 'Hanya scrim pending yang sudah dijadwalkan yang dapat dikonfirmasi.']);
            }

            $event->forceFill(['status' => 'confirmed', 'version' => $event->version + 1])->save();
            $match->forceFill(['status' => 'CONFIRMED', 'version' => $match->version + 1])->save();
            ActivityLogger::record($request, 'scrim', 'scrim.confirm', 'Scrim dikonfirmasi', 'scrim_match', $match->id,
                ['status' => 'PENDING'], ['status' => 'CONFIRMED', 'calendar_event_id' => $event->id]);

            return $match->setRelation('calendarEvent', $event);
        });
    }

    private function locked(int $matchId, int $version): ScrimMatch
    {
        $match = ScrimMatch::query()->lockForUpdate()->findOrFail($matchId);
        Gate::authorize('update', $match);
        if ($match->version !== $version) {
            throw ValidationException::withMessages(['version' => 'Scrim telah diubah. Muat ulang sebelum menyimpan.']);
        }

        return $match;
    }

    public function extendDeadline(Request $request, int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503);
        abort_if(array_diff(array_keys($request->all()), ['version', 'reason']) !== [], 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:200']]);

        return DB::transaction(function () use ($request, $matchId, $data) {
            $match = ScrimMatch::query()->lockForUpdate()->findOrFail($matchId);
            Gate::authorize('update', $match);
            if ($match->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'Scrim telah diubah. Muat ulang sebelum menyimpan.']);
            }
            $event = $match->calendarEvent()->lockForUpdate()->first();
            $match->setRelation('calendarEvent', $event);
            $deadline = ScrimTiming::deadline($match);
            $start = ScrimTiming::start($match);
            if ($match->status !== 'CONFIRMED' || $event?->status !== 'confirmed'
                || ! $deadline || ! $start->gt($deadline) || ! $start->isFuture()
                || ! ScrimMatchMemberProjection::from($match)) {
                throw ValidationException::withMessages(['reason' => 'Batas RSVP tidak dapat diperpanjang.']);
            }
            $match->forceFill(['rsvp_deadline' => 'start_game', 'version' => $match->version + 1])->save();
            ActivityLogger::record($request, 'scrim', 'scrim.rsvp_extended', 'Batas RSVP diperpanjang', 'scrim_match', $match->id,
                ['deadline' => $deadline->toISOString()], ['deadline' => $start->toISOString(), 'reason' => $data['reason']]);

            return $match;
        });
    }

    private function available(): bool
    {
        return Schema::hasTable('scrim_matches')
            && Schema::hasColumns('scrim_matches', ['start_interval_minutes', 'rsvp_deadline', 'division_id', 'team_id', 'calendar_event_id', 'status', 'version', 'opponent', 'open_room_at', 'scheduled_ends_at', 'start_game_override_at'])
            && Schema::hasTable('calendar_events')
            && Schema::hasColumns('calendar_events', ['title', 'category', 'division_id', 'team_id', 'opponent', 'starts_at', 'ends_at', 'status', 'version', 'created_by']);
    }

    private function audit(CalendarEvent $event): array
    {
        return $event->only(['category', 'division_id', 'team_id', 'starts_at', 'ends_at', 'status', 'version']);
    }
}
