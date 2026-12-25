<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\PlayerProfile;
use App\Models\ScrimMatch;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function index(): Response
    {
        $now = CarbonImmutable::now('UTC');

        return Inertia::render('Dashboard', [
            'nextMatch' => $this->nextMatch($now),
            'briefing' => $this->briefing($now),
            'rosterSummary' => $this->rosterSummary(),
            'recentActivity' => $this->recentActivity($now),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function nextMatch(CarbonImmutable $now): ?array
    {
        if (! Schema::hasTable('scrim_matches') || ! Schema::hasTable('calendar_events')) {
            return null;
        }

        $match = ScrimMatch::query()
            ->whereNotNull('calendar_event_id')
            ->whereIn('status', ScrimMatch::MEMBER_VISIBLE_STATUSES)
            ->whereHas('calendarEvent', fn ($q) => $q
                ->where('category', 'scrim')
                ->where('status', '!=', 'cancelled')
                ->where('ends_at', '>=', $now))
            ->with(['division:id,slug,name', 'team:id,name', 'calendarEvent'])
            ->get()
            ->sortBy(fn (ScrimMatch $m) => $m->calendarEvent?->starts_at?->timestamp ?? PHP_INT_MAX)
            ->first();

        if (! $match || ! $match->calendarEvent || ! $match->division) {
            return null;
        }

        $event = $match->calendarEvent;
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
            'calendar_date' => $event->starts_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
        ];
    }

    /** @return list<array{label: string, text: string}> */
    private function briefing(CarbonImmutable $now): array
    {
        $items = [];

        if (Schema::hasTable('calendar_events')) {
            $upcoming = CalendarEvent::query()
                ->where('status', '!=', 'cancelled')
                ->where('starts_at', '>=', $now)
                ->where('starts_at', '<=', $now->addDays(7))
                ->count();
            $items[] = [
                'label' => 'Agenda 7 Hari',
                'text' => $upcoming > 0 ? "{$upcoming} jadwal aktif terdaftar di kalender LX." : 'Belum ada agenda dalam 7 hari ke depan.',
            ];
        }

        if (Schema::hasTable('site_settings')) {
            $open = SiteSetting::query()->value('recruitment_open');
            $items[] = [
                'label' => 'Rekrutmen',
                'text' => $open ? 'Pendaftaran anggota baru sedang dibuka.' : 'Pendaftaran anggota baru saat ini ditutup.',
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

    /** @return list<array{id: int, title: string, category: string, when_wib: string}> */
    private function recentActivity(CarbonImmutable $now): array
    {
        if (! Schema::hasTable('calendar_events')) {
            return [];
        }

        return CalendarEvent::query()
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '>=', $now->subDays(7))
            ->orderByDesc('starts_at')
            ->limit(4)
            ->get(['id', 'title', 'category', 'starts_at'])
            ->map(fn (CalendarEvent $e): array => [
                'id' => (int) $e->id,
                'title' => (string) $e->title,
                'category' => (string) $e->category,
                'when_wib' => $e->starts_at?->copy()->setTimezone('Asia/Jakarta')->format('d M · H:i') ?? '-',
            ])
            ->all();
    }
}
