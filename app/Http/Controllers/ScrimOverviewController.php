<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\ScrimMatch;
use App\Services\DiscordDestinations;
use App\Services\ScrimMatchSummary;
use App\Services\ScrimQueues;
use App\Services\ScrimRsvpSummary;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ScrimOverviewController
{
    public function index(Request $request): Response
    {
        $canManage = Gate::allows('create', ScrimMatch::class);
        $tab = $this->pick($request, 'tab', ScrimQueues::TABS);
        $tab = $canManage && $tab ? $tab : 'next';
        $division = $this->pick($request, 'division', DiscordDestinations::SLUGS);
        $filters = $tab === 'all' ? [
            'q' => $this->search($request),
            'status' => $this->pick($request, 'status', ScrimMatch::STATUSES),
        ] : ['q' => '', 'status' => null];

        return Inertia::render('Scrim/Overview', [
            'tab' => $tab,
            'canManage' => $canManage,
            'filters' => $filters,
            'counts' => fn () => $canManage ? ScrimQueues::counts($division) : null,
            'matches' => fn () => $this->matches($request, $tab, $division, $canManage, $filters),
        ]);
    }

    /** Bookmarks of the four former admin pages; the role checks already ran. */
    public function legacy(Request $request): RedirectResponse
    {
        Gate::authorize('create', ScrimMatch::class);
        $schedule = $request->query('tab') === 'matches';
        $search = $this->search($request);
        $records = $request->routeIs('management.scrims.records');

        if ($records && ($match = $request->integer('match')) > 0) {
            return redirect()->route('management.scrims.show', ['match' => $match, 'step' => $schedule ? 'schedule' : 'result']);
        }

        return redirect()->route('scrims.overview', array_filter([
            'tab' => match (true) {
                ! $records => 'plan',
                // Only this list can be searched.
                $schedule, $search !== '' => 'all',
                default => 'result',
            },
            'division' => $this->pick($request, 'division', DiscordDestinations::SLUGS),
            'q' => $records ? $search : null,
        ]));
    }

    private function matches(Request $request, string $tab, ?string $division, bool $canManage, array $filters): LengthAwarePaginator
    {
        if (! ScrimQueues::available()) {
            return new LengthAwarePaginator([], 0, 20);
        }
        $now = CarbonImmutable::now('UTC');
        $query = ScrimQueues::query($tab, $division, $canManage)
            ->with(['division:id,slug,name', 'team:id,name', 'calendarEvent'])
            ->when($filters['q'] !== '', fn ($q) => $q->whereRaw("LOWER(opponent) LIKE ? ESCAPE '!'", [
                '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%',
            ]))
            ->when($filters['status'], fn ($q, $status) => $q->where('status', $status));
        $page = (clone $query)->paginate(20);
        // Finishing the only match on the last page must not leave an empty list behind.
        if ($page->currentPage() > $page->lastPage()) {
            $page = $query->paginate(20, page: $page->lastPage());
        }
        $page->withQueryString();
        $responses = $tab === 'next' ? ScrimRsvpSummary::for($request, $page->getCollection(), $now) : [];

        return $page->through(fn (ScrimMatch $match): array => ScrimMatchSummary::from($match)
            + ['rsvp' => $responses[$match->id] ?? null]
            + ($canManage ? [
                'created_wib' => $match->created_at?->copy()->setTimezone(CalendarEvent::TIMEZONE)->locale('id')->translatedFormat('d M · H:i'),
                'reason' => $tab === 'result' ? ScrimQueues::reason($match) : null,
            ] : []));
    }

    private function search(Request $request): string
    {
        $value = $request->query('q');

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    private function pick(Request $request, string $key, array $allowed): ?string
    {
        $value = $request->query($key);

        return in_array($value, $allowed, true) ? $value : null;
    }
}
