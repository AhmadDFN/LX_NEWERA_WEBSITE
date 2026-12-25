<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\DivisionPlacement;
use App\Models\PlayerProfile;
use App\Models\ScrimMatch;
use App\Models\SiteSetting;
use App\Support\RolePreview;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function index(Request $request): Response
    {
        $now = CarbonImmutable::now('UTC');

        return Inertia::render('Dashboard', [
            'nextMatch' => $this->nextMatch($now),
            'briefing' => $this->briefing($now),
            'rosterSummary' => $this->rosterSummary(),
            'myTeams' => $this->myTeams($request),
            'agenda' => $this->events($now, true),
            'recentActivity' => $this->events($now, false),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function nextMatch(CarbonImmutable $now): ?array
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
        $openRoom = $match->open_room_at ?? $event->starts_at;
        $startGame = $match->start_game_at ?? $openRoom?->addMinutes(15);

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
            'start_game_wib' => $startGame?->copy()->setTimezone('Asia/Jakarta')->format('H:i'),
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
