<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\ScrimMatch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/** Decides which list a match belongs to, for both the Scrim Center and the Lobby. */
final class ScrimQueues
{
    public const TABS = ['next', 'plan', 'result', 'all'];

    private const SCHEDULED = ['BOOKING', 'PENDING', 'CONFIRMED', 'LIVE'];

    public static function available(): bool
    {
        return Schema::hasTable('scrim_matches') && Schema::hasTable('calendar_events')
            && Schema::hasTable('scrim_result_revisions') && Schema::hasColumn('scrim_result_revisions', 'finalized_at');
    }

    /** @return Builder<ScrimMatch> */
    public static function query(string $queue, ?string $division, bool $manage): Builder
    {
        $now = CarbonImmutable::now('UTC');
        $query = ScrimMatch::query()->select('scrim_matches.*')->whereNotIn('status', ['CANCELLED', 'DECLINED'])
            ->when($division, fn ($q) => $q->whereHas('division', fn ($d) => $d->where('slug', $division)));
        $startsAt = CalendarEvent::query()->select('starts_at')->whereColumn('calendar_events.id', 'scrim_matches.calendar_event_id');

        return match ($queue) {
            'next' => $query->whereIn('status', $manage ? self::SCHEDULED : ['CONFIRMED', 'LIVE'])
                ->whereHas('calendarEvent', fn ($q) => $q->where('ends_at', '>', $now)
                    ->when(! $manage, fn ($e) => $e->where('category', 'scrim')->where('status', '!=', 'cancelled')))
                ->orderBy($startsAt)->orderBy('id'),
            'plan' => $query->whereNull('calendar_event_id')
                ->whereIn('status', ['BID', 'NEGOTIABLE', ...self::SCHEDULED])->orderByDesc('id'),
            'result' => $query->where(fn ($q) => $q
                ->where(fn ($late) => $late->whereIn('status', self::SCHEDULED)
                    ->whereHas('calendarEvent', fn ($e) => $e->where('ends_at', '<=', $now)))
                ->orWhere(fn ($draft) => $draft->where('status', 'COMPLETED')->notFinalized()))
                ->orderBy($startsAt)->orderBy('id'),
            default => $query->orderByDesc('id'),
        };
    }

    /** @return array{next: int, plan: int, result: int} */
    public static function counts(?string $division): array
    {
        $counts = ['next' => 0, 'plan' => 0, 'result' => 0];
        if (self::available()) {
            foreach (array_keys($counts) as $queue) {
                $counts[$queue] = self::query($queue, $division, true)->reorder()->count();
            }
        }

        return $counts;
    }

    public static function reason(ScrimMatch $match): string
    {
        return match ($match->status) {
            'PENDING' => 'Belum dikonfirmasi',
            'COMPLETED' => 'Belum final',
            default => 'Skor belum lengkap',
        };
    }
}
