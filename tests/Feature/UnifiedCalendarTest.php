<?php

use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('keeps calendar management behind privileged routes and effective roles', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/calendar?date=2026-12-20&event=7')
        ->assertInertia(fn (Assert $page) => $page->where('canEdit', true)->where('selectedDate', '2026-12-20'));
    $this->withSession(['view_as' => 'user'])->get('/calendar')
        ->assertInertia(fn (Assert $page) => $page->where('canEdit', false)->where('people', []));
    $this->get('/management/calendar')->assertForbidden();
});

it('selects only a visible event overlapping the requested WIB date', function () {
    $member = User::factory()->create(['role' => 'user']);
    $event = CalendarEvent::create([
        'title' => 'Overnight', 'category' => 'meeting', 'status' => 'confirmed',
        'starts_at' => '2026-12-19 16:00:00', 'ends_at' => '2026-12-19 17:30:00',
        'created_by' => $member->id,
    ]);
    $this->actingAs($member);
    foreach ([19, 20, 21] as $day) {
        $this->get("/calendar?date=2026-12-{$day}&event={$event->id}")
            ->assertInertia(fn (Assert $page) => $page->where('selectedEventId', $day === 21 ? null : $event->id)
                ->where('canEdit', false)->where('events.0.version', 0));
    }
    $this->get('/calendar?date=2026-12-20&event=999999')->assertInertia(fn (Assert $page) => $page->where('selectedEventId', null));
});

it('keeps the shared calendar read-only without privileged authentication', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    $manager = User::factory()->create(['role' => 'management', 'email_verified_at' => null]);
    $this->actingAs($manager)->get('/calendar')->assertInertia(fn (Assert $page) => $page
        ->where('canEdit', false)->where('people', []));
});
