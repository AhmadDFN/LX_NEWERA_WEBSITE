<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\ScrimMatch;
use Carbon\CarbonImmutable;

/** The member-safe facts about one match; contacts, notes and reasons stay with their owners. */
final class ScrimMatchSummary
{
    /** @return array<string, mixed> */
    public static function from(ScrimMatch $match): array
    {
        $event = $match->calendarEvent;
        $open = $match->open_room_at ?? $event?->starts_at;
        $start = ScrimTiming::start($match);
        $wib = fn ($time, string $format): ?string => $time?->copy()->setTimezone(CalendarEvent::TIMEZONE)->locale('id')->translatedFormat($format);
        $quota = GovernanceRules::quota((string) $match->division?->slug);

        return [
            'id' => (int) $match->id,
            'version' => (int) $match->version,
            'status' => (string) $match->status,
            'opponent' => $match->series_kind === 'zenaf' ? 'Zenaf' : ($match->opponent ?: 'Lawan'),
            'team' => $match->team?->name,
            'division' => ['slug' => (string) $match->division?->slug, 'name' => (string) $match->division?->name],
            'series' => $match->series_kind === 'zenaf' ? 'Zenaf' : self::series($match),
            'scheduled' => $match->calendar_event_id !== null,
            'date_wib' => $wib($open, 'D, d M Y'),
            'open_room_wib' => $wib($open, 'H:i'),
            'start_game_wib' => $wib($start, 'H:i'),
            'start_iso' => $start?->toISOString(),
            'calendar_date' => $event?->starts_at?->copy()->setTimezone(CalendarEvent::TIMEZONE)->toDateString(),
            'calendar_event_id' => $event?->id,
            'rsvp_deadline_wib' => $wib(ScrimTiming::deadline($match), 'd M H:i'),
            'rsvp_open' => $match->status === 'CONFIRMED' && (bool) ScrimTiming::deadline($match)?->isFuture(),
            'quota' => $quota['starter'] + $quota['substitute'],
        ];
    }

    public static function past(ScrimMatch $match, CarbonImmutable $now): bool
    {
        return $match->calendarEvent?->ends_at !== null && $match->calendarEvent->ends_at->lte($now);
    }

    private static function series(ScrimMatch $match): ?string
    {
        if (! $match->series_kind || ! $match->series_count) {
            return null;
        }

        return $match->series_kind === 'bo' ? "BO{$match->series_count}" : "{$match->series_count} gim";
    }
}
