<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use App\Services\ScrimResults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $division = Division::where('slug', 'warfare')->firstOrFail();
    $this->event = CalendarEvent::create([
        'title' => 'Scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => now('UTC')->addDay(), 'ends_at' => now('UTC')->addDays(2), 'status' => 'confirmed',
    ]);
    $this->match = ScrimMatch::create([
        'calendar_event_id' => $this->event->id, 'division_id' => $division->id, 'status' => 'CONFIRMED',
    ]);
});

it('shows lobby rsvp for a confirmed match before the deadline', function () {
    $this->actingAs(User::factory()->create())->from('/dashboard');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('nextMatch.rsvp', ['mine' => null, 'counts' => ['IN' => 0, 'TENTATIVE' => 0, 'OUT' => 0]])
        ->whereType('nextMatch.rsvp_deadline_wib', 'string'));

    $this->post(route('scrims.rsvp', $this->match), ['status' => 'IN'])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('nextMatch.rsvp.mine', 'IN')->where('nextMatch.rsvp.counts.IN', 1));
});

it('hides lobby rsvp when it cannot be answered', function (string $case) {
    $actor = User::factory()->create(['role' => 'management']);
    match ($case) {
        'live' => $this->match->update(['status' => 'LIVE']),
        'deadline' => $this->event->update(['starts_at' => now('UTC')->subHour()]),
        'unconfirmed' => $this->event->update(['status' => 'tentative']),
        'preview' => $this->withSession(['view_as' => 'user']),
    };
    $this->actingAs($actor)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('nextMatch.id', $this->match->id)->where('nextMatch.rsvp', null));
})->with(['live', 'deadline', 'unconfirmed', 'preview']);

it('matches scrim center rsvp', function () {
    $this->actingAs(User::factory()->create())->post(route('scrims.rsvp', $this->match), ['status' => 'TENTATIVE']);
    $lobby = $this->get('/dashboard')->inertiaProps('nextMatch.rsvp');
    expect($lobby['mine'])->toBe('TENTATIVE')
        ->and($this->get('/scrims')->inertiaProps('matches.data.0.rsvp'))->toBe($lobby);
});

it('shows at most three finalized results, newest first, with operation as points', function () {
    $actor = User::factory()->create(['role' => 'management']);
    $service = app(ScrimResults::class);
    $ids = [];
    foreach (['warfare', 'warfare', 'detonation', 'operation', 'draft'] as $day => $slug) {
        $division = Division::where('slug', $slug === 'draft' ? 'warfare' : $slug)->firstOrFail()->id;
        $start = now('UTC')->subDays(10 - $day);
        $event = CalendarEvent::create(['title' => 'Scrim', 'category' => 'scrim', 'division_id' => $division, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed']);
        $match = ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division, 'status' => 'CONFIRMED', 'series_kind' => 'fixed', 'series_count' => 1, 'opponent' => "Lawan $day"]);
        $game = match ($slug) {
            'operation' => ['placement' => 2, 'points' => 8],
            'detonation' => ['lx_rounds' => 13, 'opponent_rounds' => 9],
            default => ['winner' => 'lx'],
        };
        $service->save($match, 1, [['game_number' => 1] + $game], $actor->id);
        if ($slug !== 'draft') {
            $service->finalize($match, 2, $actor->id);
            array_unshift($ids, $match->id);
        }
    }
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->has('recentResults', 3)
        ->where('recentResults.0.id', $ids[0])->where('recentResults.1.id', $ids[1])->where('recentResults.2.id', $ids[2])
        ->where('recentResults.0.result', 'points')->where('recentResults.0.score_for', null)->where('recentResults.0.points', 8)
        ->where('summary.matches', 4));
});
