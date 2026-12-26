<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\DivisionPlacement;
use App\Models\PlayerProfile;
use App\Models\ScrimMatch;
use App\Models\SiteSetting;
use App\Models\Team;
use App\Services\GovernanceRules;
use App\Services\ScrimRsvpSummary;
use App\Services\ScrimTiming;
use App\Support\RolePreview;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function index(Request $request): Response
    {
        $now = CarbonImmutable::now('UTC');
        $battle = null;
        $battleData = function () use (&$battle): array {
            return $battle ??= $this->battleData();
        };

        // Closures keep the 15 second RSVP refresh from rescanning every result.
        return Inertia::render('Dashboard', [
            'divisionsStats' => fn () => $battleData()['divisionsStats'],
            'recentResults' => fn () => array_slice($battleData()['records'], 0, 3),
            'summary' => fn () => [
                'members' => $this->rosterSummary()['active'] ?? 0,
                'teams' => Schema::hasTable('teams') ? Team::count() : 0,
                'matches' => array_sum(array_column($battleData()['divisionsStats'], 'played')),
                'upcoming' => Schema::hasTable('calendar_events') ? $this->visibleEvents()
                    ->where('status', '!=', 'completed')->where('starts_at', '>', $now)->count() : 0,
            ],
            'nextMatch' => fn () => $this->nextMatch($request, $now),
            'briefing' => fn () => $this->briefing($now),
            'rosterSummary' => fn () => $this->rosterSummary(),
            'myTeams' => fn () => $this->myTeams($request),
            'agenda' => fn () => $this->events($now, true),
            'recentActivity' => fn () => $this->events($now, false),
            'pendingWork' => fn () => $this->pendingWork(),
            'pathways' => fn () => $this->pathways(),
        ]);
    }

    public function battleRecords(Request $request): Response
    {
        Gate::authorize('viewAny', ScrimMatch::class);

        $filters = $request->validate([
            'division' => 'nullable|in:warfare,operation,detonation',
            'opponent' => 'nullable|string|max:100',
            'result' => 'nullable|in:win,loss,draw,points',
            'page' => 'nullable|integer|min:1|max:1000000',
        ]);

        return Inertia::render('BattleRecords/Index', $this->battleData($filters));
    }

    private function battleData(array $filters = []): array
    {
        $stats = $records = [];
        $page = (int) ($filters['page'] ?? 1);
        unset($filters['page']);
        $total = 0;
        $payload = static function () use (&$stats, &$records, &$total, $page, $filters) {
            return [
                'divisionsStats' => array_values($stats), 'records' => $records, 'filters' => $filters,
                'pagination' => ['page' => $page, 'total' => $total, 'last' => max(1, (int) ceil($total / 20))],
            ];
        };
        if (! Schema::hasTable('divisions')) {
            return $payload();
        }

        $divisions = Division::select('id', 'slug', 'name')->whereIn('slug', ['warfare', 'detonation', 'operation'])->orderBy('id');
        if (Schema::hasTable('division_placements') && Schema::hasTable('player_profiles')) {
            foreach (['starter', 'substitute'] as $slot) {
                $divisions->withCount(["placements as {$slot}s" => fn ($q) => $q->where('slot', $slot)
                    ->whereHas('playerProfile', fn ($profile) => $profile->where('status', 'active'))]);
            }
        }
        if (Schema::hasTable('teams')) {
            $divisions->withCount('teams');
        }
        foreach ($divisions->get() as $division) {
            $teams = (int) ($division->teams_count ?? 0);
            $quota = GovernanceRules::quota($division->slug);
            $stats[$division->id] = [
                'capacity' => ['teams' => $teams, 'starter' => $teams * $quota['starter'], 'substitute' => $teams * $quota['substitute']],
                'slug' => $division->slug, 'name' => $division->name,
                'played' => 0, 'wins' => 0, 'losses' => 0, 'draws' => 0,
                'starters' => (int) ($division->starters ?? 0), 'substitutes' => (int) ($division->substitutes ?? 0),
            ];
        }

        if (Schema::hasTable('scrim_matches') && Schema::hasTable('calendar_events') && Schema::hasColumn('scrim_result_revisions', 'finalized_at')) {
            // Same revision ceiling as ScrimResults::read, without a query per series.
            $matches = ScrimMatch::select('scrim_matches.id', 'scrim_matches.division_id', 'scrim_matches.opponent', 'scrim_matches.series_kind', 'scrim_matches.series_count', 'calendar_events.starts_at')
                ->selectSub(DB::table('scrim_result_revisions')->select('games')
                    ->whereColumn('scrim_match_id', 'scrim_matches.id')->whereColumn('version', '<=', 'scrim_matches.version')
                    ->whereNotNull('finalized_at')->orderByDesc('version')->limit(1), 'result_games')
                ->join('calendar_events', 'calendar_events.id', '=', 'scrim_matches.calendar_event_id')
                ->whereIn('calendar_event_id', $this->visibleEvents()->select('calendar_events.id')->where('status', 'completed'))
                ->where('scrim_matches.status', 'COMPLETED')->whereIn('scrim_matches.division_id', array_keys($stats))
                ->orderByDesc('calendar_events.starts_at')->orderByDesc('scrim_matches.id');

            foreach ($matches->cursor() as $match) {
                $games = json_decode($match->result_games ?? '[]', true);
                $id = $match->division_id;
                $slug = $stats[$id]['slug'];
                if (! is_array($games) || ! $games || count($games) !== $match->series_count
                    || (($filters['division'] ?? null) && $filters['division'] !== $slug)
                    || ! str_contains(mb_strtolower((string) $match->opponent), mb_strtolower($filters['opponent'] ?? ''))) {
                    continue;
                }
                $for = $against = $points = 0;
                $placements = $played = [];
                foreach ($games as $game) {
                    if (($game['status'] ?? null) === 'not_played') {
                        continue;
                    }
                    if (($game['status'] ?? null) !== 'completed') {
                        continue 2;
                    }
                    $played[] = $game['game_number'];
                    if ($slug === 'operation') {
                        $points += $game['points'];
                        $placements[] = $game['placement'];
                    } elseif (in_array($game['winner'] ?? null, ['lx', 'opponent'], true)) {
                        $game['winner'] === 'lx' ? $for++ : $against++;
                    } else {
                        continue 2;
                    }
                }
                $result = $placements ? 'points' : ($for === $against ? 'draw' : ($for > $against ? 'win' : 'loss'));
                if (! $played || (($filters['result'] ?? null) && $result !== $filters['result'])) {
                    continue;
                }
                $stats[$id]['played']++;
                if ($placements) {
                    $stats[$id]['points'] = ($stats[$id]['points'] ?? 0) + $points;
                    $stats[$id]['best_placement'] = min($stats[$id]['best_placement'] ?? PHP_INT_MAX, min($placements));
                } else {
                    $stats[$id][$result === 'loss' ? 'losses' : $result.'s']++;
                }
                $total++;
                if ($total > ($page - 1) * 20 && $total <= $page * 20) {
                    $records[] = [
                        'id' => (int) $match->id, 'division' => $slug, 'opponent' => $match->opponent,
                        'date' => $match->starts_at ? CarbonImmutable::parse($match->starts_at, 'UTC')->toISOString() : null,
                        'score_for' => $placements ? null : $for, 'score_against' => $placements ? null : $against,
                        'result' => $result, 'points' => $placements ? $points : null, 'placements' => $placements,
                        'played' => $played, 'format' => $match->series_kind === 'bo' ? "BO{$match->series_count}" : "Fixed {$match->series_count}",
                    ];
                }
            }
        }
        if ($records) {
            $maps = DB::table('scrim_games')->join('scrim_maps', 'scrim_maps.id', '=', 'scrim_games.scrim_map_id')
                ->whereIn('scrim_match_id', array_column($records, 'id'))->orderBy('game_number')
                ->get(['scrim_match_id', 'game_number', 'scrim_maps.name'])->groupBy('scrim_match_id');
            foreach ($records as &$record) {
                $record['maps'] = $maps->get($record['id'], collect())->whereIn('game_number', $record['played'])
                    ->pluck('name')->unique()->values()->all();
                unset($record['played']);
            }
            unset($record);
        }

        return $payload();
    }

    /** @return array<string, mixed>|null */
    private function nextMatch(Request $request, CarbonImmutable $now): ?array
    {
        if (! Schema::hasTable('scrim_matches') || ! Schema::hasTable('calendar_events')) {
            return null;
        }

        $event = $this->visibleEvents()
            ->where('category', 'scrim')
            ->where('status', '!=', 'completed')
            ->where('ends_at', '>', $now)
            ->whereHas('scrimMatch', fn ($q) => $q->whereIn('status', ['CONFIRMED', 'LIVE']))
            ->with(['scrimMatch.division:id,slug,name', 'scrimMatch.team:id,name'])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->first();
        $match = $event?->scrimMatch;
        if (! $match || ! $match->division) {
            return null;
        }
        $match->setRelation('calendarEvent', $event);
        $openRoom = $match->open_room_at ?? $event->starts_at;
        $startGame = $match->start_game_at;

        return [
            'id' => (int) $match->id,
            'status' => (string) $match->status,
            'opponent' => $match->opponent ?: 'Lawan terjadwal',
            'team' => $match->team?->name,
            'division' => ['slug' => $match->division->slug, 'name' => $match->division->name],
            'series' => $match->series_kind && $match->series_count
                ? ($match->series_kind === 'bo' ? "BO{$match->series_count}" : "Fixed {$match->series_count}")
                : null,
            'date_wib' => $openRoom?->copy()->setTimezone('Asia/Jakarta')->format('d M Y'),
            'open_room_wib' => $openRoom?->copy()->setTimezone('Asia/Jakarta')->format('H:i'),
            'start_iso' => $startGame?->toISOString(),
            'start_game_wib' => $startGame?->copy()->setTimezone('Asia/Jakarta')->format('H:i'),
            'rsvp' => ScrimRsvpSummary::for($request, collect([$match]), $now)[$match->id] ?? null,
            'rsvp_deadline_wib' => ScrimTiming::deadline($match)?->setTimezone('Asia/Jakarta')->format('d M Y H:i'),
            'event_id' => (int) $event->id,
            'calendar_date' => $event->starts_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
        ];
    }

    /** @return list<array{label: string, text: string}> */
    private function briefing(CarbonImmutable $now): array
    {
        $items = [];

        if (Schema::hasTable('calendar_events')) {
            $upcoming = $this->visibleEvents()->where('status', '!=', 'completed')
                ->where('starts_at', '>=', $now)
                ->where('starts_at', '<=', $now->addDays(7))
                ->count();
            $items[] = [
                'label' => 'Agenda 7 Hari',
                'text' => $upcoming > 0 ? "{$upcoming} jadwal." : 'Belum ada jadwal.',
            ];
        }

        if (Schema::hasTable('site_settings')) {
            $settings = SiteSetting::find(1);
            $open = $settings?->recruitment_open && filled($settings->recruitment_url);
            $items[] = [
                'label' => 'Rekrutmen',
                'text' => $open ? 'Dibuka.' : 'Ditutup.',
            ];
        }

        return $items;
    }

    /** @return array{active: int, published: int}|null */
    private function rosterSummary(): ?array
    {
        if (! Schema::hasTable('player_profiles')) {
            return null;
        }

        $active = PlayerProfile::query()->where('status', 'active')->count();
        $published = PlayerProfile::query()->where('status', 'active')->where('publish_consent', true)->count();

        return ['active' => $active, 'published' => $published];
    }

    /** @return array{negotiations: int, unplaced: int}|null */
    private function pendingWork(): ?array
    {
        if (! Schema::hasTable('scrim_matches') || ! Schema::hasTable('player_profiles') || ! Gate::allows('create', ScrimMatch::class)) {
            return null;
        }

        return [
            'negotiations' => ScrimMatch::whereNull('calendar_event_id')->whereIn('status', ['BID', 'NEGOTIABLE'])->count(),
            'unplaced' => PlayerProfile::rosterMembers()->where('status', 'active')->where('pathway', '!=', 'casual')->doesntHave('placements')->count(),
        ];
    }

    /** @return array{competitive: int, casual: int, trial: int}|null */
    private function pathways(): ?array
    {
        if (! Schema::hasTable('player_profiles') || ! Gate::allows('create', ScrimMatch::class)) {
            return null;
        }
        $totals = PlayerProfile::where('status', 'active')->selectRaw('pathway, COUNT(*) AS total')->groupBy('pathway')->pluck('total', 'pathway');

        return [
            'competitive' => (int) ($totals['competitive'] ?? 0),
            'casual' => (int) ($totals['casual'] ?? 0),
            'trial' => (int) ($totals['trial'] ?? 0),
        ];
    }

    private function myTeams(Request $request): array
    {
        if (RolePreview::current($request) || ! Schema::hasTable('division_placements') || ! Schema::hasTable('teams') || ! Schema::hasTable('player_profiles')) {
            return [];
        }

        return DivisionPlacement::whereHas('playerProfile', fn ($q) => $q
            ->where('user_id', $request->user()->id)
            ->where('status', 'active'))
            ->whereNotNull('team_id')
            ->with(['team:id,name', 'division:id,name'])
            ->get()
            ->map(fn ($p) => ['division' => $p->division->name, 'name' => $p->team->name])
            ->all();
    }

    private function visibleEvents(): Builder
    {
        $query = CalendarEvent::query()->where('status', '!=', 'cancelled');
        if (Schema::hasTable('scrim_matches')) {
            // Match the member calendar projection, including nullable team identity.
            $query
                ->where(fn ($q) => $q->doesntHave('scrimMatch')
                    ->orWhereHas('scrimMatch', fn ($m) => $m->whereIn('status', ScrimMatch::MEMBER_VISIBLE_STATUSES)
                        ->where('calendar_events.category', 'scrim')
                        ->whereHas('division')
                        ->whereColumn('calendar_events.division_id', 'scrim_matches.division_id')
                        ->where(fn ($q) => $q
                            ->whereColumn('calendar_events.team_id', 'scrim_matches.team_id')
                            ->orWhere(fn ($q) => $q->whereNull('calendar_events.team_id')->whereNull('scrim_matches.team_id')))));
        }

        return $query;
    }

    private function events(CarbonImmutable $now, bool $upcoming): array
    {
        if (! Schema::hasTable('calendar_events')) {
            return [];
        }
        $query = $this->visibleEvents();
        if ($upcoming) {
            $query->where('status', '!=', 'completed')->where('starts_at', '>', $now)->orderBy('starts_at')->limit(5);
        } else {
            $query->whereBetween('starts_at', [$now->subDays(7), $now])->orderByDesc('starts_at')->limit(4);
        }

        return $query->orderBy('id')
            ->get(['id', 'title', 'category', 'starts_at'])
            ->map(fn (CalendarEvent $e): array => [
                'id' => (int) $e->id,
                'title' => $e->category === 'scrim' ? 'Scrim LX' : (string) $e->title,
                'category' => (string) $e->category,
                'calendar_date' => $e->starts_at->setTimezone(CalendarEvent::TIMEZONE)->toDateString(),
                'when_wib' => $e->starts_at?->copy()->setTimezone('Asia/Jakarta')->format('d M · H:i') ?? '-',
            ])
            ->all();
    }
}
