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
    $this->post('/management/calendar', calendarPayload(['category' => 'scrim', 'division_id' => $warfare->id]))->assertSessionHasErrors('category');
    $event = CalendarEvent::create(calendarPayload(['category' => 'scrim', 'division_id' => $warfare->id, 'version' => 1]));
    // Removing the division on an existing scrim is refused too.
    $this->patch('/management/calendar/'.$event->id, calendarPayload(['category' => 'scrim', 'division_id' => null, 'version' => 1]))
        ->assertSessionHasErrors('division_id');
    // Non-scrim events stay division-optional.
    $this->patch('/management/calendar/'.$event->id, calendarPayload(['category' => 'internal', 'division_id' => null, 'version' => 1]))
        ->assertSessionHasNoErrors();
    expect($event->fresh()->category)->toBe('internal');
});

it('projects safe readiness for each event destination without exposing Discord credentials', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $detonation = Division::firstOrCreate(['slug' => 'detonation'], ['name' => 'Detonation 5v5']);
    $operation = Division::firstOrCreate(['slug' => 'operation'], ['name' => 'Hazard Operations 3v3']);
    config([
        'services.discord.enabled' => true,
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_channel_id' => '770000000000000000',
        'services.discord.calendar_webhook' => 'https://discord.com/api/webhooks/880000000000000000/fixture-calendar-token-xxxxxxxxxxxx',
        'services.discord.scrims.detonation.channel_id' => '771000000000000000',
        'services.discord.scrims.detonation.webhook' => 'https://discord.com/api/webhooks/881000000000000000/fixture-detonation-token-xxxxxxxxxxxx',
        'izuna.channel_id' => '779000000000000000',
    ]);
    $base = [
        'starts_at' => '2026-12-20 13:00:00',
        'ends_at' => '2026-12-20 15:00:00',
        'status' => 'confirmed',
        'created_by' => $manager->id,
        'version' => 1,
    ];
    CalendarEvent::create($base + [
        'title' => 'Routed QA scrim',
        'category' => 'scrim',
        'division_id' => $detonation->id,
    ]);
    CalendarEvent::create($base + [
        'title' => 'Unrouted QA scrim',
        'category' => 'scrim',
        'division_id' => $operation->id,
    ]);
    CalendarEvent::create($base + [
        'title' => 'General QA meeting',
        'category' => 'meeting',
    ]);

    $this->actingAs($manager)->get('/management/calendar?date=2026-12-20')
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.0.discord_destination.label', 'Scrim · Detonation 5v5')
            ->where('events.0.discord_destination.ready', true)
            ->where('events.0.discord_publishable', true)
            ->where('events.1.discord_destination.ready', false)
            ->where('events.1.discord_destination.reason', 'Destinasi scrim divisi ini belum dikonfigurasi atau tidak valid. Scrim tidak dialihkan ke kalender umum.')
            ->where('events.1.discord_publishable', false)
            ->where('events.2.discord_destination.label', 'Kalender umum')
            ->where('events.2.discord_destination.ready', true)
            ->where('events.2.discord_publishable', true))
        ->assertDontSee('fixture-calendar-token')
        ->assertDontSee('fixture-detonation-token')
        ->assertDontSee('770000000000000000')
        ->assertDontSee('771000000000000000');
});

it('disables event publication during role preview even when its destination is ready', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    config([
        'services.discord.enabled' => true,
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_channel_id' => '770000000000000000',
        'services.discord.calendar_webhook' => 'https://discord.com/api/webhooks/880000000000000000/fixture-calendar-token-xxxxxxxxxxxx',
        'izuna.channel_id' => '779000000000000000',
    ]);
    $event = CalendarEvent::create([
        'title' => 'Preview QA meeting',
        'category' => 'meeting',
        'starts_at' => '2026-12-20 13:00:00',
        'ends_at' => '2026-12-20 15:00:00',
        'status' => 'confirmed',
        'created_by' => $owner->id,
        'version' => 1,
    ]);

    $this->actingAs($owner)->withSession(['view_as' => 'management'])
        ->get('/management/calendar?date=2026-12-20')
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.0.discord_destination.ready', true)
            ->where('events.0.discord_publishable', false)
            ->where('events.0.discord_publish_reason', 'Publikasi dinonaktifkan selama pratinjau role.'));

    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertForbidden();
});
