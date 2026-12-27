<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use App\Models\User;
use App\Services\ScrimResults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('requires authentication for battle records', function () {
    $this->get('/battle-records')->assertRedirect(route('login'));
});

it('counts upcoming visible events and exposes the game start in UTC', function () {
    $division = Division::where('slug', 'warfare')->firstOrFail();
    $start = now('UTC')->addDay()->startOfMinute();
    $event = CalendarEvent::create(['title' => 'Scrim', 'category' => 'scrim', 'division_id' => $division->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'status' => 'confirmed']);
    ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division->id, 'status' => 'CONFIRMED']);
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('summary', ['members' => 0, 'teams' => 0, 'matches' => 0, 'upcoming' => 1])
        ->where('nextMatch.start_iso', $start->addMinutes(15)->toISOString()));
});

it('shares only the latest member-visible finalized series and active readiness counts', function () {
    $actor = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'warfare')->firstOrFail();
    $profile = PlayerProfile::create(['ign' => 'Tester', 'pathway' => 'competitive', 'status' => 'active']);
    $profile->placements()->create(['division_id' => $division->id, 'team_id' => $division->teams()->create(['name' => 'Test'])->id, 'slot' => 'starter']);
    $results = app(ScrimResults::class);
    foreach (['visible', 'hidden', 'live', 'operation', 'missing'] as $case) {
        $id = $case === 'operation' ? Division::where('slug', 'operation')->firstOrFail()->id : $division->id;
        $event = $case === 'hidden' ? null : CalendarEvent::create(['title' => 'Scrim', 'category' => 'scrim', 'division_id' => $id, 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'confirmed']);
        $match = ScrimMatch::create(['calendar_event_id' => $event?->id, 'division_id' => $id, 'status' => $case === 'missing' ? 'COMPLETED' : 'CONFIRMED', 'series_kind' => 'fixed', 'series_count' => 1, 'opponent' => 'Opponent']);
        if ($case === 'missing') {
            continue;
        }
        $games = $case === 'operation' ? [['game_number' => 1, 'placement' => 1, 'points' => 8]] : [['game_number' => 1, 'winner' => 'lx']];
        $results->save($match, 1, $case === 'live' ? [] : $games, $actor->id);
        if ($case !== 'live') {
            $results->finalize($match, 2, $actor->id);
        }
        if ($case === 'visible') {
            $results->save($match, 3, [['game_number' => 1, 'winner' => 'opponent']], $actor->id, 'Bukti baru');
            $this->actingAs($actor)->get('/battle-records')->assertInertia(fn (Assert $page) => $page->where('records.0.result', 'win'));
            $results->finalize($match, 4, $actor->id);
        }
    }
    $this->actingAs(User::factory()->create(['role' => 'user']));
    $dashboard = $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('summary.matches', 2)->where('summary.members', 1)->missing('records'));
    $stats = $dashboard->inertiaProps('divisionsStats');
    $count = $division->teams()->count();
    expect(collect($stats)->firstWhere('slug', 'warfare'))->toEqual(['capacity' => ['teams' => $count, 'starter' => 20 * $count, 'substitute' => 5 * $count], 'slug' => 'warfare', 'name' => $division->name, 'played' => 1, 'wins' => 0, 'losses' => 1, 'draws' => 0, 'starters' => 1, 'substitutes' => 0]);
    $this->get('/battle-records')->assertInertia(fn (Assert $page) => $page->component('BattleRecords/Index', false)->where('divisionsStats', $stats)->has('records', 2)
        ->where('records.0.points', 8)->where('records.0.placements', [1])->where('records.1.result', 'loss')->missing('records.1.reason'));
});

it('filters before paging over one hundred finalized draws and hides drafts', function () {
    $actor = User::factory()->create(['role' => 'management']);
    $id = Division::where('slug', 'warfare')->firstOrFail()->id;
    $service = app(ScrimResults::class);
    $start = now()->subDays(2);
    foreach (range(0, 102) as $i) {
        $event = CalendarEvent::create(['title' => 'Scrim', 'category' => 'scrim', 'division_id' => $id, 'starts_at' => $start, 'ends_at' => now(), 'status' => 'confirmed']);
        $match = ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $id, 'status' => 'CONFIRMED', 'series_kind' => 'fixed', 'series_count' => 2, 'opponent' => $i ? 'Other' : 'First']);
        $service->save($match, 1, [['game_number' => 1, 'winner' => 'lx'], ['game_number' => 2, 'winner' => 'opponent']], $actor->id);
        if ($i !== 102) {
            $service->finalize($match, 2, $actor->id);
        }
    }
    $this->actingAs(User::factory()->create())->get('/battle-records?division=warfare')->assertInertia(fn (Assert $page) => $page->has('records', 20)->where('pagination.total', 102));
    $this->get('/battle-records?page=6')->assertInertia(fn (Assert $page) => $page->has('records', 2)->where('records.1.opponent', 'First'));
    $this->get('/battle-records?opponent=First')->assertInertia(fn (Assert $page) => $page->has('records', 1)->where('records.0.result', 'draw')->where('records.0.format', 'Fixed 2'));
});

function finalizedScrim(string $slug, array $game, array $extra = []): ScrimMatch
{
    $id = Division::where('slug', $slug)->sole()->id;
    $actor = User::factory()->create(['role' => 'management']);
    $event = CalendarEvent::create(['title' => 'Scrim', 'category' => 'scrim', 'division_id' => $id, 'team_id' => $extra['team_id'] ?? null, 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'confirmed']);
    $match = ScrimMatch::create($extra + ['calendar_event_id' => $event->id, 'division_id' => $id, 'status' => 'CONFIRMED', 'series_kind' => 'fixed', 'series_count' => 1, 'opponent' => 'Lawan']);
    app(ScrimResults::class)->save($match, 1, [['game_number' => 1] + $game], $actor->id);
    app(ScrimResults::class)->finalize($match, 2, $actor->id);

    return $match->refresh();
}

it('shows the team and only the media members may open', function () {
    $team = Division::where('slug', 'warfare')->sole()->teams()->create(['name' => 'Tim uji']);
    $match = finalizedScrim('warfare', ['winner' => 'lx'], ['team_id' => $team->id]);
    $plain = finalizedScrim('operation', ['placement' => 2, 'points' => 8]);
    foreach ([['MEMBER_VISIBLE', now()], ['MEMBER_VISIBLE', null], ['PRIVATE', null], ['ARCHIVED', now()]] as [$visibility, $approved]) {
        (new ScrimMedia)->forceFill(['scrim_match_id' => $match->id, 'uploaded_by' => User::first()->id, 'kind' => 'vod', 'vod_url' => 'https://youtu.be/abcdefghijk', 'visibility' => $visibility, 'approved_at' => $approved])->save();
    }
    $rows = fn (User $user) => collect($this->actingAs($user)->get('/battle-records')->assertOk()->inertiaProps('records'))->keyBy('id');
    $member = $rows(User::factory()->create());
    expect($member[$match->id])->toMatchArray(['team' => 'Tim uji', 'media_count' => 1])
        ->and($member[$plain->id])->toMatchArray(['team' => null, 'media_count' => 0])
        ->and($this->get('/battle-records')->inertiaProps('canManage'))->toBeFalse()
        ->and($this->actingAs(User::factory()->create(['role' => 'management']))->get('/battle-records')->inertiaProps('canManage'))->toBeTrue()
        ->and($rows(User::factory()->create(['role' => 'management']))[$match->id]['media_count'])->toBe(3);
});

it('keeps win rates whole while the division and result filters narrow the list', function () {
    finalizedScrim('warfare', ['winner' => 'lx']);
    finalizedScrim('warfare', ['winner' => 'opponent'], ['opponent' => 'Rival']);
    finalizedScrim('detonation', ['lx_rounds' => 13, 'opponent_rounds' => 9]);
    $this->actingAs(User::factory()->create());
    $played = fn (string $query) => collect($this->get('/battle-records'.$query)->inertiaProps('divisionsStats'))->pluck('played', 'slug')->all();
    expect($played('?result=win'))->toEqual(['warfare' => 2, 'detonation' => 1, 'operation' => 0])
        ->and($this->get('/battle-records?result=win')->inertiaProps('pagination.total'))->toBe(2)
        ->and($played('?division=detonation'))->toEqual(['warfare' => 2, 'detonation' => 1, 'operation' => 0])
        ->and($this->get('/battle-records?division=detonation')->inertiaProps('pagination.total'))->toBe(1)
        ->and($played('?opponent=rival'))->toEqual(['warfare' => 1, 'detonation' => 0, 'operation' => 0]);
});
