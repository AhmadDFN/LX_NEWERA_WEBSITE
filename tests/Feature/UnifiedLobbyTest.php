<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('separates visible upcoming events from activity and links to the event in WIB', function () {
    $this->travelTo(now('UTC')->parse('2026-12-01 16:00:00 UTC'));
    $division = Division::where('slug', 'warfare')->firstOrFail();
    foreach ([-1, 0, 1, 2, 3, 4, 5, 6] as $i) {
        $event = CalendarEvent::create(['title' => "Event $i", 'category' => 'scrim', 'division_id' => $division->id, 'starts_at' => now('UTC')->addHours($i * 2 + 1), 'ends_at' => now('UTC')->addHours($i * 2 + 2), 'status' => 'confirmed']);
        ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division->id, 'version' => 1, 'status' => $i === 0 ? 'PENDING' : 'CONFIRMED']);
        if ($i === 1) {
            $first = $event->id;
        }
    }
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('nextMatch.event_id', $first)->where('nextMatch.calendar_date', '2026-12-02')->has('agenda', 5)->where('agenda.0.id', $first)->where('agenda.1.title', 'Scrim LX')->has('recentActivity', 1)->where('recentActivity.0.title', 'Scrim LX')->missing('pendingWork')->where('myTeams', []));
});

it('counts only unscheduled open negotiations for management', function () {
    foreach (['BID', 'NEGOTIABLE', 'DECLINED'] as $status) {
        ScrimMatch::create(['division_id' => Division::firstOrFail()->id, 'version' => 1, 'status' => $status]);
    }
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/management')->assertInertia(fn (Assert $page) => $page->where('pendingWork.negotiations', 2));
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
