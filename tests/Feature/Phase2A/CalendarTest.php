<?php

use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function calendarPayload(array $overrides = []): array
{
    return array_replace([
        'title' => 'QA scrim fixture',
        'category' => 'internal',
        'division_id' => null,
        'team_id' => null,
        'pic_user_id' => null,
        'opponent' => 'QA opponent',
        'format' => '20v20',
        'starts_at' => '2026-12-20T20:00',
        'ends_at' => '2026-12-20T22:00',
        'status' => 'tentative',
        'notes' => 'Shared fixture note',
    ], $overrides);
}

it('restricts calendar mutation to effective management and owner roles', function () {
    $member = User::factory()->create(['role' => 'user']);
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $this->get('/calendar')->assertRedirect(route('login'));
    $this->actingAs($member)->get('/calendar')->assertOk();
    $this->get('/management/calendar')->assertForbidden();
    $this->post('/management/calendar', calendarPayload())->assertForbidden();
    $this->actingAs($owner)->withSession(['view_as' => 'user'])->post('/management/calendar', calendarPayload())->assertForbidden();
    $this->withSession(['view_as' => null])->actingAs($manager)->post('/management/calendar', calendarPayload())->assertSessionHasNoErrors();
    expect(CalendarEvent::count())->toBe(1);
});

it('materializes bounded weekly repetitions in UTC and reads dates in WIB', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/calendar', calendarPayload(['repeat_weeks' => 3]))->assertSessionHasNoErrors();
    $events = CalendarEvent::orderBy('starts_at')->get();
    expect($events)->toHaveCount(3);
    expect($events[0]->starts_at->format('Y-m-d H:i'))->toBe('2026-12-20 13:00');
    expect($events[2]->starts_at->format('Y-m-d H:i'))->toBe('2027-01-03 13:00');
    expect($events->pluck('series_key')->unique())->toHaveCount(1);
    expect($events[0]->series_key)->not->toBeNull();
    expect(ActivityLog::where('action', 'calendar.create')->count())->toBe(3);
    $this->get('/management/calendar?date=2026-12-20')->assertInertia(fn (Assert $page) => $page
        ->component('Calendar/Index')->where('canEdit', true)
        ->where('events.0.starts_at', '2026-12-20T20:00'));
    $member = User::factory()->create(['role' => 'user']);
    $this->actingAs($member)->get('/calendar?date=2026-12-20')->assertInertia(fn (Assert $page) => $page
        ->where('canEdit', false)->where('people', [])->where('events.0.pic_user_id', null)->where('events.0.version', 0));
});

it('rejects invalid dates, mismatched teams, excessive repeats and unauthorized fields', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $member = User::factory()->create(['role' => 'user']);
    $division = Division::firstOrCreate(['slug' => 'warfare'], ['name' => 'Havoc Warfare']);
    $other = Division::firstOrCreate(['slug' => 'operation'], ['name' => 'Hazard Operations 3v3']);
    $team = Team::create(['division_id' => $other->id, 'name' => 'QA team']);
    $this->actingAs($manager);
    $this->post('/management/calendar', calendarPayload(['ends_at' => '2026-12-20T19:00']))->assertSessionHasErrors('ends_at');
    $this->post('/management/calendar', calendarPayload(['division_id' => $division->id, 'team_id' => $team->id]))->assertSessionHasErrors('team_id');
    $this->post('/management/calendar', calendarPayload(['pic_user_id' => $member->id]))->assertSessionHasErrors('pic_user_id');
    $this->post('/management/calendar', calendarPayload(['repeat_weeks' => 13]))->assertSessionHasErrors('repeat_weeks');
    $this->post('/management/calendar', calendarPayload(['room_password' => 'invalid']))->assertForbidden();
    expect(CalendarEvent::count())->toBe(0);
});

it('retains cancelled events and rejects stale edits without overwriting changes', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/calendar', calendarPayload())->assertSessionHasNoErrors();
    $event = CalendarEvent::sole();
    $this->patch('/management/calendar/'.$event->id, calendarPayload(['version' => 1, 'status' => 'cancelled']))->assertSessionHasNoErrors();
    expect($event->fresh()->status)->toBe('cancelled');
    expect($event->fresh()->version)->toBe(2);
    $this->patch('/management/calendar/'.$event->id, calendarPayload(['version' => 1, 'status' => 'confirmed']))->assertSessionHasErrors('version');
    expect($event->fresh()->status)->toBe('cancelled');
    $audit = ActivityLog::where('action', 'calendar.update')->sole();
    expect($audit->changes['after']['status'])->toBe('cancelled');
    expect($audit->changes['after'])->not->toHaveKey('notes');
});

it('requires a supported division for scrim events on create and update', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $warfare = Division::firstOrCreate(['slug' => 'warfare'], ['name' => 'Havoc Warfare']);
    $this->actingAs($manager);
    // A scrim without a division has no Discord destination: refused at creation, not just publication.
    $this->post('/management/calendar', calendarPayload(['category' => 'scrim']))->assertSessionHasErrors('division_id');
    expect(CalendarEvent::count())->toBe(0);
    $this->post('/management/calendar', calendarPayload(['category' => 'scrim', 'division_id' => $warfare->id]))->assertSessionHasNoErrors();
    $event = CalendarEvent::sole();
    // Removing the division on an existing scrim is refused too.
    $this->patch('/management/calendar/'.$event->id, calendarPayload(['category' => 'scrim', 'division_id' => null, 'version' => 1]))
        ->assertSessionHasErrors('division_id');
    // Non-scrim events stay division-optional.
    $this->patch('/management/calendar/'.$event->id, calendarPayload(['category' => 'internal', 'division_id' => null, 'version' => 1]))
        ->assertSessionHasNoErrors();
    expect($event->fresh()->category)->toBe('internal');
});
