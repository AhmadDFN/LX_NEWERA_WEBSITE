<?php

use App\Models\ScrimMatch;
use App\Services\GovernanceRules;

it('uses the match interval for the lobby and publishes roster capacities', function () {
    $match = (new ScrimMatch)->forceFill(['open_room_at' => '2026-12-26 10:00:00', 'start_interval_minutes' => 7]);
    expect($match->start_game_at->format('H:i'))->toBe('10:07');
    $this->get('/roster')->assertInertia(fn ($page) => $page->where('capacities.operation.starter', 3));
});

it('shares initial per-team limits and timing across workspaces', function () {
    foreach (['warfare' => [20, 5], 'detonation' => [5, 2], 'operation' => [3, 2]] as $division => [$starter, $substitute]) {
        expect(GovernanceRules::quota($division))->toMatchArray(compact('starter', 'substitute'));
    }

    expect(GovernanceRules::interval())->toBe(15)
        ->and(GovernanceRules::deadline())->toBe('open_room');
});
