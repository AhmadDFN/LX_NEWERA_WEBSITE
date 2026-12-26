<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScrimMatch;
use App\Services\ScrimBuilder;
use App\Services\ScrimTiming;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ScrimBuilderController
{
    public function create(Request $request, ScrimBuilder $builder)
    {
        Gate::authorize('create', ScrimMatch::class);

        return Inertia::render('admin/ScrimBuilder', ['builder' => $builder->props()]);
    }

    public function edit(Request $request, int $match, ScrimBuilder $builder)
    {
        $model = ScrimMatch::query()->findOrFail($match);
        Gate::authorize('update', $model);

        return Inertia::render('admin/ScrimBuilder', ['builder' => $builder->props($model)]);
    }

    public function store(Request $request, ScrimBuilder $builder)
    {
        $saved = $builder->store($request);

        return $request->expectsJson()
            ? response()->json($this->payload($saved), 201)
            : $this->destination($saved);
    }

    public function update(Request $request, int $match, ScrimBuilder $builder)
    {
        $saved = $builder->update($request, $match);

        return $request->expectsJson()
            ? response()->json($this->payload($saved))
            : $this->destination($saved);
    }

    private function destination(ScrimMatch $saved)
    {
        $division = $saved->division?->slug;

        return in_array($saved->status, ['PENDING', 'CONFIRMED'], true)
        ? redirect()->route('management.scrims.records', ['tab' => 'matches', 'match' => $saved->id, 'division' => $division])
        : redirect()->route('management.scrims.index', compact('division'));
    }

    private function payload(ScrimMatch $match): array
    {
        return [
            'match_id' => (int) $match->id,
            'version' => (int) $match->version,
            'status' => (string) $match->status,
            'calendar_event_id' => null,
            'start_game_at' => ScrimTiming::start($match)?->toISOString(),
        ];
    }
}
