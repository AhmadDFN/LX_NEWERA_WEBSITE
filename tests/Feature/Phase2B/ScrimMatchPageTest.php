<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function matchPageScrim(string $status, ?string $when = null, bool $final = false): ScrimMatch
{
    $division = Division::where('slug', 'warfare')->sole();
    $start = $when === 'past' ? now()->subDay() : now()->addDay();
    $event = $when ? CalendarEvent::create([
        'title' => 'Synthetic scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2), 'status' => 'confirmed', 'version' => 1,
    ]) : null;
    $match = ScrimMatch::create([
        'division_id' => $division->id, 'status' => $status, 'version' => 2, 'opponent' => 'Synthetic opponent',
        'calendar_event_id' => $event?->id, 'open_room_at' => $event?->starts_at, 'scheduled_ends_at' => $event?->ends_at,
        'series_kind' => 'fixed', 'series_count' => 1, 'negotiation_notes' => 'private-note-fixture',
    ]);
    $match->contacts()->create(['division_id' => $division->id, 'position' => 1, 'channel' => 'whatsapp', 'value' => 'private-contact-fixture']);
    if ($status === 'COMPLETED') {
        DB::table('scrim_result_revisions')->insert([
            'scrim_match_id' => $match->id, 'version' => 2, 'games' => '[]', 'created_at' => now(),
            'finalized_at' => $final ? now() : null,
        ]);
    }

    return $match;
}

it('opens the step that needs work', function (string $status, ?string $when, bool $final, string $step, array $can) {
    $match = matchPageScrim($status, $when, $final);

    $this->actingAs(User::factory()->create(['role' => 'management']))->get("/management/scrims/{$match->id}")
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Scrim/Match')
        ->where('step', $step)
        ->where('match.id', $match->id)->where('match.version', 2)->where('match.status', $status)
        ->where('match.scheduled', $when !== null)->where('match.past', $when === 'past')->where('match.finalized', $final)
        ->where('match.division.slug', 'warfare')
        ->where('match.can', fn ($actual) => collect($actual)->filter()->keys()->sort()->values()->all() === collect($can)->sort()->values()->all())
        ->where('builder.match.negotiation_notes', 'private-note-fixture')
        ->where('builder.match.contacts.0.value', 'private-contact-fixture'));
})->with([
    'bid' => ['BID', null, false, 'agreement', ['edit', 'decline']],
    'negotiable' => ['NEGOTIABLE', null, false, 'agreement', ['edit', 'decline']],
    'pending' => ['PENDING', null, false, 'schedule', ['edit', 'schedule', 'decline']],
    'confirmed' => ['CONFIRMED', null, false, 'schedule', ['edit', 'schedule', 'decline', 'result']],
    'pending ahead' => ['PENDING', 'future', false, 'schedule', ['edit', 'schedule', 'confirm', 'cancel']],
    'confirmed ahead' => ['CONFIRMED', 'future', false, 'schedule', ['edit', 'schedule', 'cancel', 'result']],
    'pending past' => ['PENDING', 'past', false, 'schedule', ['edit', 'schedule', 'confirm', 'cancel']],
    'confirmed past' => ['CONFIRMED', 'past', false, 'result', ['edit', 'schedule', 'cancel', 'result']],
    'live' => ['LIVE', 'future', false, 'result', ['cancel', 'result']],
    'completed draft' => ['COMPLETED', 'past', false, 'result', ['result']],
    'completed final' => ['COMPLETED', 'past', true, 'media', ['result']],
    'declined' => ['DECLINED', null, false, 'agreement', []],
]);

it('keeps an explicit valid step and ignores an unknown one', function () {
    $match = matchPageScrim('BID');
    $this->actingAs(User::factory()->create(['role' => 'management']));
    foreach (['media' => 'media', 'result' => 'result', 'unknown' => 'agreement'] as $given => $expected) {
        $this->get("/management/scrims/{$match->id}?step={$given}")->assertInertia(fn (Assert $page) => $page->where('step', $expected));
    }
    $this->get("/management/scrims/{$match->id}?step[]=media")->assertOk();
    $this->get('/management/scrims/999999')->assertNotFound();
});

it('denies members, View As and guests', function () {
    $match = matchPageScrim('CONFIRMED', 'future');
    $url = "/management/scrims/{$match->id}";
    $this->get($url)->assertRedirect('/login');
    foreach ([$this->actingAs(User::factory()->create())->get($url),
        $this->actingAs(User::factory()->create(['role' => 'management']))->withSession(['view_as' => 'user'])->get($url)] as $response) {
        $response->assertForbidden()->assertDontSee('private-note-fixture')->assertDontSee('private-contact-fixture');
    }
});

it('starts a new match on the agreement step without a match', function () {
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/management/scrims/builder')
        ->assertInertia(fn (Assert $page) => $page->component('Scrim/Match')->where('step', 'agreement')->where('match', null)->where('builder.match', null));
});

it('sends the builder address to the agreement step', function () {
    $match = matchPageScrim('BID');
    $this->actingAs(User::factory()->create(['role' => 'management']))->get("/management/scrims/{$match->id}/builder")
        ->assertRedirect("/management/scrims/{$match->id}?step=agreement");
});

it('returns to the match after saving', function (string $status, string $step) {
    $this->actingAs(User::factory()->create(['role' => 'management']))->post('/management/scrims', [
        'division_id' => Division::where('slug', 'warfare')->sole()->id, 'status' => $status, 'contacts' => [['label' => 'PIC LX', 'value' => 'Internal', 'channel' => 'other'], ['label' => 'PIC Lawan', 'value' => 'External', 'channel' => 'other']],
        'open_room_at' => '2028-01-01T19:00', 'ends_at' => '2028-01-01T21:00',
        'opponent' => 'Synthetic opponent', 'series_kind' => 'fixed', 'series_count' => 1,
    ])->assertRedirect('/management/scrims/'.ScrimMatch::sole()->id.'?step='.$step);
})->with([['BID', 'agreement'], ['NEGOTIABLE', 'agreement'], ['PENDING', 'schedule'], ['CONFIRMED', 'schedule']]);

it('fills the schedule of a match that only its calendar event knows', function () {
    $match = matchPageScrim('CONFIRMED', 'future');
    $match->calendarEvent->update(['starts_at' => '2027-01-31 17:30:00', 'ends_at' => '2027-01-31 19:30:00']);
    $match->update(['open_room_at' => null, 'scheduled_ends_at' => null]);

    $this->actingAs(User::factory()->create(['role' => 'management']))->get("/management/scrims/{$match->id}?step=schedule")
        ->assertInertia(fn (Assert $page) => $page
            ->where('match.open_room_at', '2027-02-01T00:30')->where('match.ends_at', '2027-02-01T02:30'));
});
