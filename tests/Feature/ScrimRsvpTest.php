<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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
    $this->url = route('scrims.rsvp', $this->match);
});

it('disables RSVP when its schema is incomplete', function (string $missing) {
    $this->actingAs(User::factory()->create());
    $this->get('/scrims')->assertInertia(fn (Assert $page) => $page->where('matches.data.0.rsvp.counts.IN', 0));

    if ($missing === 'table') {
        Schema::drop('scrim_rsvps');
    } elseif ($missing === 'index') {
        Schema::table('scrim_rsvps', fn ($table) => $table->dropUnique(['scrim_match_id', 'user_id']));
    } else {
        Schema::dropColumns('scrim_rsvps', [$missing]);
    }

    $this->postJson($this->url, ['status' => 'IN'])->assertServiceUnavailable();
    $this->get('/scrims')->assertInertia(fn (Assert $page) => $page->where('matches.data.0.rsvp', null));
})->with(['table', 'status', 'updated_at', 'index']);

it('stores one RSVP per actor and match, ignoring submitted identity', function () {
    [$actor, $other] = User::factory()->count(2)->create();
    $this->actingAs($actor)->from('/scrims');
    foreach (['IN', 'TENTATIVE', 'OUT'] as $status) {
        $this->post($this->url, ['status' => $status, 'user_id' => $other->id])->assertRedirect('/scrims');
        $this->assertDatabaseHas('scrim_rsvps', ['user_id' => $actor->id, 'scrim_match_id' => $this->match->id, 'status' => $status]);
    }
    $this->actingAs($other)->post($this->url, ['status' => 'IN'])->assertRedirect();
    $this->assertDatabaseCount('scrim_rsvps', 2);
});

it('rejects guest, invalid status and role preview writes', function () {
    $this->post($this->url, ['status' => 'IN'])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post($this->url, ['status' => 'maybe'])->assertSessionHasErrors('status');
    $this->actingAs(User::factory()->create(['role' => 'management']))->withSession(['view_as' => 'user'])
        ->post($this->url, ['status' => 'IN'])->assertForbidden();
    $this->assertDatabaseCount('scrim_rsvps', 0);
});

it('rejects closed or hidden scrims even for managers', function (string $status) {
    $this->match->update(['status' => $status]);
    $this->actingAs(User::factory()->create(['role' => 'management']))->post($this->url, ['status' => 'IN'])->assertForbidden();
    $this->assertDatabaseCount('scrim_rsvps', 0);
})->with(['PENDING', 'COMPLETED', 'CANCELLED', 'LIVE']);

it('rejects cancelled or already started events', function () {
    $this->actingAs(User::factory()->create());
    $this->event->update(['status' => 'cancelled']);
    $this->post($this->url, ['status' => 'IN'])->assertForbidden();
    $this->event->update(['status' => 'confirmed', 'starts_at' => now('UTC')->subHour()]);
    $this->post($this->url, ['status' => 'IN'])->assertForbidden();
    $this->assertDatabaseCount('scrim_rsvps', 0);
});
