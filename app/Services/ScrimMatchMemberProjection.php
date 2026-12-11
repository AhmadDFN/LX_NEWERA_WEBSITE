<?php

namespace App\Services;

use App\Models\ScrimMatch;

class ScrimMatchMemberProjection
{
    /**
     * Return only fields safe for an authenticated member-facing Calendar projection.
     * Unscheduled negotiations and incomplete records are deliberately not projected.
     *
     * @return array<string, mixed>|null
     */
    public static function from(ScrimMatch $match): ?array
    {
        if ($match->calendar_event_id === null
            || ! in_array($match->status, ScrimMatch::MEMBER_VISIBLE_STATUSES, true)) {
            return null;
        }

        $match = clone $match;
        $match->loadMissing(['division', 'team', 'calendarEvent']);
        $event = $match->calendarEvent;

        if (! $event || ! $match->division
            || $event->category !== 'scrim'
            || (int) $event->division_id !== (int) $match->division_id
            || ($event->team_id === null ? null : (int) $event->team_id) !== ($match->team_id === null ? null : (int) $match->team_id)) {
            return null;
        }

        return [
            'id' => (int) $match->id,
            'status' => $match->status,
            'division' => [
                'slug' => $match->division->slug,
                'name' => $match->division->name,
            ],
            'team' => $match->team?->name,
            'calendar_event' => [
                'id' => (int) $event->id,
                'starts_at_utc' => $event->starts_at?->utc()->toISOString(),
                'ends_at_utc' => $event->ends_at?->utc()->toISOString(),
                'status' => $event->status,
            ],
        ];
    }
}
