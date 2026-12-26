<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Services\DiscordDestinations;
use App\Services\ScrimMatchMemberProjection;
use App\Services\ScrimTiming;
use App\Support\RolePreview;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ScrimOverviewController
{
    public function index(Request $request): Response
    {
        $divisionFilter = $request->query('division');
        $divisionFilter = is_string($divisionFilter) && in_array($divisionFilter, DiscordDestinations::SLUGS, true)
            ? $divisionFilter
            : null;

        $canManage = Gate::allows('create', ScrimMatch::class);
        $divisions = Schema::hasTable('divisions')
            ? Division::query()->whereIn('slug', DiscordDestinations::SLUGS)->orderBy('id')->get(['id', 'slug', 'name'])
                ->map(fn (Division $d): array => ['slug' => (string) $d->slug, 'name' => (string) $d->name])
                ->values()->all()
            : [];

        $now = CarbonImmutable::now('UTC');
        $featured = null;
        $upcoming = [];
        $recentResults = [];
        $negotiations = [];

        if (Schema::hasTable('scrim_matches') && Schema::hasTable('calendar_events')) {
            $base = ScrimMatch::query()
                ->whereNotNull('calendar_event_id')
                ->whereIn('status', ScrimMatch::MEMBER_VISIBLE_STATUSES)
                ->when($divisionFilter, fn ($q) => $q->whereHas('division', fn ($d) => $d->where('slug', $divisionFilter)))
                ->with(['division:id,slug,name', 'team:id,name', 'calendarEvent']);

            $upcomingRows = (clone $base)
                ->whereHas('calendarEvent', fn ($q) => $q->where('category', 'scrim')->where('status', '!=', 'cancelled')->where('ends_at', '>=', $now))
                ->get()
                ->sortBy(fn (ScrimMatch $m) => $m->calendarEvent?->starts_at?->timestamp ?? PHP_INT_MAX)
                ->values();

            if ($upcomingRows->isNotEmpty()) {
                $rows = $upcomingRows->take(4);
                $responses = $this->responses($request, $rows->filter(fn (ScrimMatch $match) => $match->status === 'CONFIRMED'
                    && $match->calendarEvent?->status === 'confirmed'
                    && $match->calendarEvent->ends_at?->gt($now)
                    && ScrimTiming::deadline($match)?->gt($now)
                    && ScrimMatchMemberProjection::from($match) !== null
                    && Gate::allows('view', $match))->modelKeys());
                $upcoming = $rows->map(fn (ScrimMatch $m) => $this->project($m) + ['rsvp' => $responses[$m->id] ?? null])->all();
                $featured = $upcoming[0];
            }

            $recentResults = (clone $base)
                ->where('status', 'COMPLETED')
                ->orderByDesc('id')
                ->limit(4)
                ->get()
                ->map(fn (ScrimMatch $m) => $this->project($m))
                ->all();
        }

        if ($canManage && Schema::hasTable('scrim_matches')) {
            $negotiations = ScrimMatch::query()
                ->whereNull('calendar_event_id')
                ->whereIn('status', ['BID', 'NEGOTIABLE'])
                ->when($divisionFilter, fn ($q) => $q->whereHas('division', fn ($d) => $d->where('slug', $divisionFilter)))
                ->with(['division:id,slug,name', 'team:id,name'])
                ->orderByDesc('id')
                ->limit(4)
                ->get()
                ->map(fn (ScrimMatch $m): array => [
                    'id' => (int) $m->id,
                    'status' => (string) $m->status,
                    'opponent' => $m->opponent ?: 'Opponent',
                    'division' => $m->division?->name ?? '-',
                ])
                ->all();
        }

        return Inertia::render('Scrim/Overview', [
            'divisions' => $divisions,
            'activeDivision' => $divisionFilter,
            'featured' => $featured,
            'upcoming' => $upcoming,
            'recentResults' => $recentResults,
            'negotiations' => $negotiations,
            'canManage' => $canManage,
        ]);
    }

    /** @param list<int> $ids */
    private function responses(Request $request, array $ids): array
    {
        if (! $ids || RolePreview::current($request) || ! ScrimRsvpController::schemaReady()) {
            return [];
        }

        $responses = array_fill_keys($ids, ['mine' => null, 'counts' => ['IN' => 0, 'TENTATIVE' => 0, 'OUT' => 0]]);
        $totals = DB::table('scrim_rsvps')->whereIn('scrim_match_id', $ids)
            ->select('scrim_match_id', 'status')
            ->selectRaw('COUNT(*) AS total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS mine', [$request->user()->id])
            ->groupBy('scrim_match_id', 'status')->get();

        foreach ($totals as $row) {
            if (! isset($responses[$row->scrim_match_id]['counts'][$row->status])) {
                continue;
            }
            $responses[$row->scrim_match_id]['counts'][$row->status] = (int) $row->total;
            if ($row->mine) {
                $responses[$row->scrim_match_id]['mine'] = $row->status;
            }
        }

        return $responses;
    }

    /** @return array<string, mixed> */
    private function project(ScrimMatch $m): array
    {
        $event = $m->calendarEvent;
        $open = $m->open_room_at ?? $event?->starts_at;
        $start = ScrimTiming::start($m);

        return [
            'id' => (int) $m->id,
            'status' => (string) $m->status,
            'opponent' => $m->opponent ?: 'Opponent',
            'team' => $m->team?->name ?? 'LX',
            'division' => ['slug' => (string) ($m->division?->slug ?? ''), 'name' => (string) ($m->division?->name ?? '')],
            'series' => $m->series_kind && $m->series_count ? ($m->series_kind === 'bo' ? "BO{$m->series_count}" : "Fixed {$m->series_count}") : '-',
            'date_wib' => $open?->copy()->setTimezone('Asia/Jakarta')->format('d M Y') ?? '-',
            'open_room_wib' => $open?->copy()->setTimezone('Asia/Jakarta')->format('H:i') ?? '-',
            'start_game_wib' => $start?->copy()->setTimezone('Asia/Jakarta')->format('H:i') ?? '-',
            'rsvp_deadline_wib' => ScrimTiming::deadline($m)?->setTimezone('Asia/Jakarta')->format('d M Y H:i'),
            'calendar_event_id' => $event?->id,
            'calendar_date' => $event?->starts_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
        ];
    }
}
