<?php

namespace App\Http\Controllers\Admin;

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Services\DiscordDestinations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $division = $this->division($request);
        $matches = ScrimMatch::query()
            ->when($division, fn ($q) => $q->whereHas('division', fn ($d) => $d->where('slug', $division)))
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

    public function records(Request $request)
    {
        Gate::authorize('create', ScrimMatch::class);
        abort_unless($this->available(), 503);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = trim($filters['q'] ?? '');
        $division = $this->division($request);
        $matches = $request->query('tab') === 'matches';
        $tab = $matches ? 'matches' : 'records';
        $match = $request->integer('match') ?: null;
        $columns = ['id', 'division_id', 'opponent', 'status', 'version'];
        if ($matches) {
            abort_unless(Schema::hasColumns('scrim_matches', ['open_room_at', 'scheduled_ends_at']), 503);
            array_push($columns, 'calendar_event_id', 'open_room_at', 'scheduled_ends_at');
        }
        $records = ScrimMatch::query()->select($columns)->with('division:id,name');
        if (! $matches) {
            abort_unless(Schema::hasColumns('scrim_result_revisions', ['scrim_match_id', 'version', 'finalized_at']), 503);
            $records->selectSub(DB::table('scrim_result_revisions')
                ->selectRaw('CASE WHEN finalized_at IS NULL THEN 0 ELSE 1 END')
                ->whereColumn('scrim_match_id', 'scrim_matches.id')
                ->whereColumn('version', '<=', 'scrim_matches.version')
                ->orderByDesc('version')->limit(1), 'finalized');
            $records->withCasts(['finalized' => 'boolean']);
        }
        $records = $records
            ->when($division, fn ($q) => $q->whereHas('division', fn ($d) => $d->where('slug', $division)))
            ->when($match, fn ($q) => $q->whereKey($match))
            ->when(! $match && $query !== '', fn ($builder) => $builder->where('opponent', 'like', '%'.$query.'%'))
            ->orderByDesc('id')->simplePaginate(20, ['*'], 'page', $match ? 1 : null)
            ->appends(['q' => $query, 'division' => $division, 'tab' => $tab, 'match' => $match]);
        if ($matches) {
            $records->through(fn (ScrimMatch $row) => [
                'id' => $row->id, 'division' => $row->division?->only('name'), 'opponent' => $row->opponent,
                'status' => $row->status, 'version' => $row->version, 'scheduled' => $row->calendar_event_id !== null,
                'open_room_at' => $row->open_room_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
                'ends_at' => $row->scheduled_ends_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            ]);
        }

        return Inertia::render('admin/ScrimRecords', compact('records', 'query', 'tab', 'division', 'match'));
    }

    private function division(Request $request): ?string
    {
        $slug = $request->query('division');

        return in_array($slug, DiscordDestinations::SLUGS, true) ? $slug : null;
    }

    private function available(): bool
    {
        return Schema::hasTable('scrim_matches')
            && Schema::hasColumns('scrim_matches', ['division_id', 'team_id', 'calendar_event_id', 'status', 'version', 'opponent'])
            && Schema::hasTable('divisions');
    }
}
