<?php

namespace App\Http\Controllers\Admin;

use App\Models\CalendarEvent;
use App\Models\ScrimMatch;
use App\Services\CalendarProjectionEngine;
use App\Services\ScrimBuilder;
use App\Services\ScrimMatchSummary;
use App\Services\ScrimRsvpSummary;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ScrimMatchController
{
    private const STEPS = ['agreement', 'schedule', 'result', 'media'];

    public function show(Request $request, int $match, ScrimBuilder $builder): Response
    {
        $model = ScrimMatch::query()->select('scrim_matches.*')->withFinalized()
            ->with(['division:id,slug,name', 'team:id,name', 'calendarEvent'])->findOrFail($match);
        Gate::authorize('update', $model);
        abort_if($model->status === 'CANCELLED', 404);

        $now = CarbonImmutable::now('UTC');
        $past = ScrimMatchSummary::past($model, $now);
        $step = $request->query('step');

        return Inertia::render('Scrim/Match', [
            'builder' => $builder->props($model),
            'step' => in_array($step, self::STEPS, true) ? $step : $this->step($model, $past),
            'match' => ScrimMatchSummary::from($model) + [
                'open_room_at' => ($model->open_room_at ?? $model->calendarEvent?->starts_at)?->copy()->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
                'ends_at' => ($model->scheduled_ends_at ?? $model->calendarEvent?->ends_at)?->copy()->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
                'finalized' => (bool) $model->finalized,
                'past' => $past,
                'rsvp' => ScrimRsvpSummary::for($request, collect([$model]), $now)[$model->id] ?? null,
                'can' => $this->can($model),
                'games' => $model->games()->orderBy('game_number')->get(['id', 'game_number'])
                    ->map(fn ($game) => ['id' => $game->id, 'number' => $game->game_number]),
            ],
        ]);
    }

    private function step(ScrimMatch $match, bool $past): string
    {
        return match (true) {
            $match->status === 'COMPLETED' => $match->finalized ? 'media' : 'result',
            $match->status === 'LIVE', $match->status === 'CONFIRMED' && $past => 'result',
            in_array($match->status, ['BOOKING', 'PENDING', 'CONFIRMED'], true) => 'schedule',
            default => 'agreement',
        };
    }

    /** Mirrors the guards of ScrimBuilder, CalendarProjectionEngine and ScrimResults; they still decide. */
    private function can(ScrimMatch $match): array
    {
        $scheduled = $match->calendar_event_id !== null;
        $open = ! $scheduled && in_array($match->status, ['BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED'], true);

        return [
            'edit' => $open || in_array($match->status, ['BOOKING', 'PENDING', 'CONFIRMED'], true) && ($match->series_kind === 'zenaf' || $match->division->slug !== 'operation'),
            'decline' => $open,
            'schedule' => in_array($match->status, ['BOOKING', 'PENDING', 'CONFIRMED'], true),
            'confirm' => $scheduled && $match->status === 'PENDING',
            'cancel' => $scheduled && in_array($match->status, ['BOOKING', 'PENDING', 'CONFIRMED', 'LIVE'], true),
            'result' => in_array($match->status, ['CONFIRMED', 'LIVE', 'COMPLETED'], true),
        ];
    }

    public function decline(Request $request, int $match, CalendarProjectionEngine $engine): RedirectResponse
    {
        $engine->decline($request, $match);

        return back();
    }

    public function confirm(Request $request, int $match, CalendarProjectionEngine $engine): RedirectResponse
    {
        $engine->confirm($request, $match);

        return back();
    }
}
