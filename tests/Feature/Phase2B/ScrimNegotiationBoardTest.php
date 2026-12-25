<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function phase2bBoardDivision(): Division
{
    return Division::query()->where('slug', 'warfare')->firstOrFail();
}

function phase2bBoardManager(): User
{
    return User::factory()->create(['role' => 'management']);
}

function phase2bBoardMatch(array $attributes = []): ScrimMatch
{
    return ScrimMatch::query()->create(array_merge([
        'division_id' => phase2bBoardDivision()->id,
        'status' => 'BID',
        'version' => 1,
        'opponent' => 'Synthetic opponent',
    ], $attributes));
}

function phase2bBoardEvent(Team $team): CalendarEvent
{
    return CalendarEvent::query()->create([
        'title' => 'Synthetic scheduled scrim',
        'category' => 'scrim',
        'division_id' => $team->division_id,
        'team_id' => $team->id,
        'starts_at' => '2026-12-26 13:00:00',
        'ends_at' => '2026-12-26 15:00:00',
        'status' => 'confirmed',
    ]);
}

it('shows only unscheduled negotiation matches in a management-only allowlisted projection', function () {
    $division = phase2bBoardDivision();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic board team']);
    $bid = phase2bBoardMatch(['status' => 'BID', 'team_id' => $team->id]);
    $negotiable = phase2bBoardMatch(['status' => 'NEGOTIABLE']);

    // Linked (scheduled), terminal and non-negotiation statuses must not appear.
    $event = phase2bBoardEvent($team);
    phase2bBoardMatch(['status' => 'PENDING', 'calendar_event_id' => $event->id, 'team_id' => $team->id]);
    phase2bBoardMatch(['status' => 'CANCELLED']);
    phase2bBoardMatch(['status' => 'CONFIRMED']);

    $this->actingAs(phase2bBoardManager())->get('/management/scrims')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/ScrimNegotiationBoard')
            ->has('negotiations', 2)
            ->where('negotiations.0.id', $negotiable->id)
            ->where('negotiations.1.id', $bid->id)
            ->where('negotiations.0.status', 'NEGOTIABLE')
            ->where('negotiations.0.division.slug', 'warfare')
            ->where('negotiations.0.team', null)
            ->where('negotiations.1.team', 'Synthetic board team')
            ->where('negotiations.0.opponent', 'Synthetic opponent')
            ->has('negotiations.0', fn (Assert $row) => $row
                ->hasAll(['id', 'version', 'status', 'division', 'team', 'opponent', 'created_at'])
                ->missingAll(['calendar_event_id', 'open_room_at', 'scheduled_ends_at', 'notes', 'private_contact', 'room_password'])
                ->etc())
            ->where('statuses', ['BID', 'NEGOTIABLE'])
            ->where('canBuild', true));
});

it('denies members, View As Member and guests from the negotiation board', function () {
    phase2bBoardMatch();
    $manager = phase2bBoardManager();

    $this->get('/management/scrims')->assertRedirect('/login');

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get('/management/scrims')->assertForbidden();

    $this->actingAs($manager)->withSession(['view_as' => 'user'])
        ->get('/management/scrims')->assertForbidden();
});

it('fails closed with 503 when the Scrim schema is unavailable', function () {
    Schema::shouldReceive('hasTable')->andReturnFalse();

    $this->actingAs(phase2bBoardManager())->get('/management/scrims')->assertStatus(503);
});

it('never serializes private or dynamic attributes into the board projection', function () {
    $match = phase2bBoardMatch();
    $match->setAttribute('private_contact', 'private-contact-fixture');
    $match->setAttribute('room_password', 'room-secret-fixture');
    $match->setAttribute('private_media_path', 'private-media-fixture');

    $response = $this->actingAs(phase2bBoardManager())->get('/management/scrims');

    expect($response->getContent())->not->toContain('private-contact-fixture', 'room-secret-fixture', 'private-media-fixture');
});
it('lists all match stages separately from negotiations without private notes', function () {
    $match = phase2bBoardMatch(['status' => 'COMPLETED', 'negotiation_notes' => 'private']);
    $url = '/management/scrims/records';
    $this->actingAs(phase2bBoardManager())->get($url)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/ScrimRecords')
            ->where('records.data.0.id', $match->id)
            ->missing('records.data.0.negotiation_notes'));
    $this->actingAs(User::factory()->create(['role' => 'user']))->get($url)->assertForbidden();
});
