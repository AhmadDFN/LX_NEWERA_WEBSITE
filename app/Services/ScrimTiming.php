<?php

namespace App\Services;

use App\Models\ScrimMatch;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class ScrimTiming
{
    public static function interval(?ScrimMatch $match): int
    {
        return $match?->start_interval_minutes ?? ($match?->calendar_event_id ? 15 : GovernanceRules::interval());
    }

    public static function start(ScrimMatch $match): ?CarbonImmutable
    {
        $open = $match->open_room_at ?? $match->calendarEvent?->starts_at;

        return $match->start_game_override_at ?? $open?->toImmutable()->addMinutes(self::interval($match));
    }

    public static function deadline(ScrimMatch $match): ?CarbonImmutable
    {
        if ($match->series_kind === 'zenaf') {
            return null;
        }
        $open = $match->calendarEvent?->starts_at?->toImmutable();
        $start = self::start($match);
        if (! $open || ! $start || $start->lt($open) || ! $match->calendarEvent->ends_at?->gt($start)) {
            return null;
        }

        return $match->rsvp_deadline === 'start_game' ? $start : $open;
    }

    public static function validate(CarbonImmutable $open, CarbonImmutable $end, int $minutes, ?CarbonImmutable $override): void
    {
        $effective = $override ?? $open->addMinutes($minutes);
        if ($effective->lt($open) || $effective->gte($end)) {
            throw ValidationException::withMessages(['start_game_at' => 'Start Game harus sejak Open Room dan sebelum selesai.']);
        }
    }
}
