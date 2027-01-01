<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('keeps calendar links available before the scrim tables exist', function () {
    $this->travelTo(now('UTC')->parse('2026-12-01 16:00:00 UTC'));
    $event = CalendarEvent::create(['title' => 'Training', 'category' => 'training', 'starts_at' => now('UTC')->addHour(), 'ends_at' => now('UTC')->addHours(2), 'status' => 'confirmed']);
    Schema::rename('scrim_matches', 'unavailable_scrim_matches');
    try {
        $this->actingAs(User::factory()->create(['role' => 'management']))->get('/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('agenda.0.href', "/calendar?date=2026-12-02&event={$event->id}"));
    } finally {
        Schema::rename('unavailable_scrim_matches', 'scrim_matches');
    }
})->skip(fn () => config('database.default') !== 'sqlite', 'Transactional schema change requires SQLite.');

it('separates visible upcoming events from activity and links to the event in WIB', function () {
    $this->travelTo(now('UTC')->parse('2026-12-01 16:00:00 UTC'));
    $division = Division::where('slug', 'warfare')->firstOrFail();
    foreach ([-1, 0, 1, 2, 3, 4, 5, 6] as $i) {
        $event = CalendarEvent::create(['title' => "Event $i", 'category' => 'scrim', 'division_id' => $division->id, 'starts_at' => now('UTC')->addHours($i * 2 + 1), 'ends_at' => now('UTC')->addHours($i * 2 + 2), 'status' => 'confirmed']);
        ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division->id, 'version' => 1, 'opponent' => "Opponent $i", 'status' => $i === 0 ? 'PENDING' : 'CONFIRMED']);
        if ($i === 1) {
            $first = $event->id;
        }
    }
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('nextMatch.calendar_event_id', $first)->where('nextMatch.calendar_date', '2026-12-02')->has('agenda', 5)->where('agenda.0.id', $first)->where('agenda.0.when_wib', fn ($when) => str_contains($when, ' Des · '))->where('agenda.0.title', 'Scrim LX')->where('agenda.0.href', "/calendar?date=2026-12-02&event=$first")->where('agenda.1.title', 'Scrim LX')->has('recentActivity', 1)->where('recentActivity.0.title', 'Scrim LX')->where('pendingWork', null)->where('myTeams', []));
});

it('links manager agenda entries to the scrim page with the opponent title', function () {
    $this->travelTo(now('UTC')->parse('2026-12-01 16:00:00 UTC'));
    $division = Division::where('slug', 'warfare')->firstOrFail();
    $event = CalendarEvent::create(['title' => 'Scrim vs Alpha', 'category' => 'scrim', 'division_id' => $division->id, 'starts_at' => now('UTC')->addHour(), 'ends_at' => now('UTC')->addHours(2), 'status' => 'confirmed']);
    $match = ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division->id, 'version' => 1, 'opponent' => 'Alpha', 'status' => 'CONFIRMED']);
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('agenda.0.title', 'Scrim · Alpha')
        ->where('agenda.0.href', "/management/scrims/{$match->id}"));
    $this->withSession(['view_as' => 'user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('agenda.0.title', 'Scrim LX')
        ->where('agenda.0.href', "/calendar?date=2026-12-02&event={$event->id}"));
});

it('moves pending work and pathways to the lobby for admins only', function () {
    foreach (['BID', 'NEGOTIABLE', 'DECLINED'] as $status) {
        ScrimMatch::create(['division_id' => Division::firstOrFail()->id, 'version' => 1, 'status' => $status]);
    }
    PlayerProfile::create(['ign' => 'Unplaced', 'pathway' => 'trial', 'status' => 'active']);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('pendingWork', ['plan' => 2, 'result' => 0, 'unplaced' => 1])
        ->where('pathways', ['competitive' => 0, 'casual' => 0, 'trial' => 1]));
    $this->withSession(['view_as' => 'user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('pendingWork', null)->where('pathways', null));
});

it('counts only players the unplaced category lists', function () {
    $division = Division::where('slug', 'warfare')->firstOrFail();
    PlayerProfile::create(['ign' => 'A placed', 'pathway' => 'competitive', 'status' => 'active'])
        ->placements()->create(['division_id' => $division->id, 'team_id' => Team::firstOrCreate(['division_id' => $division->id, 'name' => 'Test team'])->id, 'slot' => 'starter', 'squad_code' => 'A']);
    PlayerProfile::create(['ign' => 'B casual', 'pathway' => 'casual', 'status' => 'active']);
    PlayerProfile::create(['ign' => 'C inactive', 'pathway' => 'trial', 'status' => 'inactive']);
    PlayerProfile::create(['ign' => 'D staff', 'pathway' => 'competitive', 'status' => 'active', 'official_staff_key' => 'staff-d']);
    $manager = User::factory()->create(['role' => 'management']);
    PlayerProfile::create(['user_id' => $manager->id, 'ign' => 'E manager', 'pathway' => 'competitive', 'status' => 'active']);
    $this->actingAs($manager)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('pendingWork.unplaced', 0));

    PlayerProfile::create(['ign' => 'Z waiting', 'pathway' => 'trial', 'status' => 'active']);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('pendingWork.unplaced', 1));
    $this->get('/management/roster?category=unplaced')->assertInertia(fn (Assert $page) => $page->has('profiles.data', 1)->where('profiles.data.0.ign', 'Z waiting'));
    $this->get('/management/roster')->assertInertia(fn (Assert $page) => $page->where('profiles.data.0.ign', 'A placed'));
});

it('keeps the lobby open but hides admin work without privileged authentication', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/dashboard')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('pendingWork', null)->where('pathways', null));
});

it('sends the old homes to the lobby after the role check', function () {
    $this->actingAs(User::factory()->create())->get('/management')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/management')->assertRedirect('/dashboard');
    $this->get('/superadmin')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']))->get('/superadmin')->assertRedirect('/dashboard');
});

it('shows only own active team and hides it during role preview', function () {
    $user = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'warfare')->firstOrFail();
    $team = Team::create(['division_id' => $division->id, 'name' => 'Test team']);
    $profile = PlayerProfile::create(['user_id' => $user->id, 'ign' => 'TestPlayer', 'pathway' => 'competitive', 'status' => 'active']);
    $profile->placements()->create(['division_id' => $division->id, 'team_id' => $team->id, 'slot' => 'starter']);
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('myTeams', [['division' => $division->name, 'name' => $team->name]]));
    $this->withSession(['view_as' => 'user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('myTeams', []));
});

it('shares division quotas from the governance rules', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->missing('divisionQuotas'));
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->has('divisionQuotas', 3)
        ->where('divisionQuotas.0', ['slug' => 'warfare', 'name' => 'Havoc Warfare', 'starter' => 20, 'substitute' => 5]));
});

function lobbyScrim(string $slug, string $status, ?int $hours): ScrimMatch
{
    $division = Division::where('slug', $slug)->sole();
    $event = $hours === null ? null : CalendarEvent::create(['title' => "Scrim {$slug}", 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => now('UTC')->addHours($hours), 'ends_at' => now('UTC')->addHours($hours + 1), 'status' => 'confirmed']);

    return ScrimMatch::create(['calendar_event_id' => $event?->id, 'division_id' => $division->id, 'version' => 1, 'status' => $status, 'opponent' => "Lawan {$slug}"]);
}

it('counts lobby tasks with the same rules as Scrim Center', function () {
    lobbyScrim('warfare', 'BID', null);
    lobbyScrim('detonation', 'CONFIRMED', null);
    lobbyScrim('detonation', 'CONFIRMED', -3);
    lobbyScrim('operation', 'LIVE', -3);
    PlayerProfile::create(['ign' => 'Unplaced', 'pathway' => 'trial', 'status' => 'active']);
    $this->actingAs(User::factory()->create(['role' => 'management']));
    foreach (['' => [2, 2], '?division=detonation' => [1, 1], '?division=warfare' => [1, 0]] as $query => [$plan, $result]) {
        $counts = $this->get('/scrims'.$query)->inertiaProps('counts');
        expect($this->get('/dashboard'.$query)->inertiaProps('pendingWork'))->toBe(['plan' => $plan, 'result' => $result, 'unplaced' => 1])
            ->and($counts['plan'])->toBe($plan)->and($counts['result'])->toBe($result);
    }
});

it('scopes the lobby to one division', function () {
    lobbyScrim('warfare', 'CONFIRMED', 2);
    $ahead = lobbyScrim('detonation', 'CONFIRMED', 5);
    CalendarEvent::create(['title' => 'Rapat', 'category' => 'other', 'starts_at' => now('UTC')->addHours(3), 'ends_at' => now('UTC')->addHours(4), 'status' => 'confirmed']);
    $this->actingAs(User::factory()->create())->get('/dashboard?division=detonation')->assertInertia(fn (Assert $page) => $page
        ->where('division', 'detonation')
        ->where('nextMatch.id', $ahead->id)->where('nextMatch.quota', 7)
        ->has('divisionsStats', 1)->where('divisionsStats.0.slug', 'detonation')
        ->has('agenda', 2)->where('agenda.0.title', 'Rapat')->where('agenda.1.id', $ahead->calendar_event_id)
        ->where('summary.upcoming', 2));
    $this->get('/dashboard?division=operation')->assertInertia(fn (Assert $page) => $page->where('nextMatch', null)->has('agenda', 1));
});

it('ignores an unknown division', function () {
    lobbyScrim('warfare', 'CONFIRMED', 2);
    foreach (['?division=unknown', '?division[]=warfare'] as $query) {
        $this->actingAs(User::factory()->create())->get('/dashboard'.$query)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('division', null)->has('divisionsStats', 3)->where('nextMatch.opponent', 'Lawan warfare'));
    }
});
