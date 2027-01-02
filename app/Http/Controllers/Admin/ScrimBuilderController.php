<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScrimMatch;
use App\Services\ScrimBuilder;
use App\Services\ScrimTiming;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ScrimBuilderController
{
    public function create(Request $request, ScrimBuilder $builder)
    {
        Gate::authorize('create', ScrimMatch::class);

        return Inertia::render('Scrim/Match', ['builder' => $builder->props(), 'step' => 'agreement', 'match' => null]);
    }

    public function edit(int $match): RedirectResponse
    {
        Gate::authorize('update', ScrimMatch::query()->findOrFail($match));

        return redirect()->route('management.scrims.show', ['match' => $match, 'step' => 'agreement']);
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

    private function destination(ScrimMatch $saved): RedirectResponse
    {
        return redirect()->route('management.scrims.show', [
            'match' => $saved->id,
            'step' => in_array($saved->status, ['BOOKING', 'PENDING', 'CONFIRMED'], true) ? 'schedule' : 'agreement',
        ]);
    }

    private function payload(ScrimMatch $match): array
    {
        return [
            'match_id' => (int) $match->id,
            'version' => (int) $match->version,
            'status' => (string) $match->status,
            'calendar_event_id' => $match->calendar_event_id,
            'start_game_at' => ScrimTiming::start($match)?->toISOString(),
        ];
    }
}
