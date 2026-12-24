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
    private const INPUTS = ['version', 'timezone', 'open_room_at', 'ends_at'];

    public function schedule(Request $request, int $matchId): ScrimMatch
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim dan kalender belum dijalankan.');
        abort_if(array_diff(array_keys($request->all()), self::INPUTS) !== [], 403);

        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'timezone' => ['required', 'string', 'in:Asia/Jakarta'],
            'open_room_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'ends_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after:open_room_at', 'before:2100-01-01'],
        ]);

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
            if (! in_array($match->status, ['PENDING', 'CONFIRMED'], true)) {
                throw ValidationException::withMessages(['status' => 'Hanya scrim pending atau confirmed yang dapat dijadwalkan.']);
            }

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
                    ->whereIn('status', ['PENDING', 'CONFIRMED', 'LIVE'])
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
                'title' => 'Scrim · '.($match->opponent ?: 'Opponent'),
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
                'version' => $match->version + 1,
            ])->save();

            ActivityLogger::record($request, 'scrim', $before === [] ? 'scrim.schedule' : 'scrim.reschedule', 'Scrim dijadwalkan', 'scrim_match', $match->id,
                $before,
                ['calendar_event_id' => $event->id, 'division_id' => $match->division_id, 'team_id' => $match->team_id,
                    'open_room_at' => $openRoom->toISOString(), 'ends_at' => $endsAt->toISOString(), 'status' => $match->status]);

            return $match->fresh(['calendarEvent']);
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
            if (! in_array($match->status, ['PENDING', 'CONFIRMED', 'LIVE'], true) || $match->calendar_event_id === null) {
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

    private function available(): bool
    {
        return Schema::hasTable('scrim_matches')
            && Schema::hasColumns('scrim_matches', ['division_id', 'team_id', 'calendar_event_id', 'status', 'version', 'opponent', 'open_room_at', 'scheduled_ends_at'])
            && Schema::hasTable('calendar_events')
            && Schema::hasColumns('calendar_events', ['title', 'category', 'division_id', 'team_id', 'opponent', 'starts_at', 'ends_at', 'status', 'version', 'created_by']);
    }

    private function audit(CalendarEvent $event): array
    {
        return $event->only(['category', 'division_id', 'team_id', 'starts_at', 'ends_at', 'status', 'version']);
    }
}
