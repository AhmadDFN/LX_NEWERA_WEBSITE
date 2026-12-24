<?php

namespace App\Http\Controllers\Admin;

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Services\DiscordDestinations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class ScrimNegotiationController
{
    public function index(Request $request)
    {
        abort_unless($this->available(), 503, 'Migrasi Scrim belum dijalankan.');

        // The board carries management-only negotiation context; create is the
        // mayManage ability (effective-role + privileged-authentication aware).
        Gate::authorize('create', ScrimMatch::class);

        $matches = ScrimMatch::query()
            ->whereNull('calendar_event_id')
            ->whereIn('status', ['BID', 'NEGOTIABLE'])
            ->with(['division:id,slug,name', 'team:id,name'])
            ->orderByDesc('id')
            ->get();

        return Inertia::render('admin/ScrimNegotiationBoard', [
            'negotiations' => $matches->map(fn (ScrimMatch $match): array => [
                'id' => (int) $match->id,
                'version' => (int) $match->version,
                'status' => (string) $match->status,
                'division' => $match->division === null ? null : [
                    'slug' => (string) $match->division->slug,
                    'name' => (string) $match->division->name,
                ],
                'team' => $match->team?->name,
                'opponent' => $match->opponent,
                'created_at' => $match->created_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'),
            ])->values()->all(),
            'statuses' => ['BID', 'NEGOTIABLE'],
            'canBuild' => Gate::allows('create', ScrimMatch::class),
            'builderUrl' => route('management.scrims.builder'),
            'divisions' => Division::query()
                ->whereIn('slug', DiscordDestinations::SLUGS)
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (Division $division): array => [
                    'id' => (int) $division->id,
                    'slug' => (string) $division->slug,
                    'name' => (string) $division->name,
                ])->all(),
        ]);
    }

    private function available(): bool
    {
        return Schema::hasTable('scrim_matches')
            && Schema::hasColumns('scrim_matches', ['division_id', 'team_id', 'calendar_event_id', 'status', 'version', 'opponent'])
            && Schema::hasTable('divisions');
    }
}
