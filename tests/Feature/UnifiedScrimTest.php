<?php

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('opens the saved pending match and updates one official calendar projection', function () {
    $response = $this->actingAs(User::factory()->create(['role' => 'management']))->post('/management/scrims', ['division_id' => Division::where('slug', 'warfare')->firstOrFail()->id, 'contacts' => [['label' => 'PIC LX', 'value' => 'Internal', 'channel' => 'other'], ['label' => 'PIC Lawan', 'value' => 'External', 'channel' => 'other']],
        'open_room_at' => '2028-01-01T19:00', 'ends_at' => '2028-01-01T21:00', 'status' => 'PENDING', 'opponent' => 'Test', 'series_kind' => 'fixed', 'series_count' => 2]);
    $match = ScrimMatch::sole();
    $url = route('management.scrims.show', ['match' => $match->id, 'step' => 'schedule']);
    $response->assertRedirect($url);
    expect($match->calendar_event_id)->not->toBeNull();
    foreach ([2, 3] as $version) {
        $this->from($url)->put('/management/scrims/'.$match->id.'/schedule', ['version' => $version, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2027-01-01T19:00', 'ends_at' => '2027-01-01T2'.$version.':00'])->assertSessionHasNoErrors()->assertRedirect($url);
    }
    expect($match->refresh()->calendar_event_id)->not->toBeNull();
    $this->assertDatabaseCount('calendar_events', 1);
    $this->assertDatabaseCount('scrim_matches', 1);
});

it('books and submits one private match, then cancels it out of both lists', function (string $slug) {
    $creator = User::factory()->create(['role' => 'management']);
    $this->actingAs($creator);
    $input = [
        'division_id' => Division::where('slug', $slug)->sole()->id,
        'status' => 'BOOKING', 'series_kind' => 'bo', 'series_count' => 3,
        'open_room_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d').'T19:00',
        'ends_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d').'T21:00',
    ];
    $this->postJson('/management/scrims', $input)->assertSessionHasErrors(['contacts', 'opponent']);
    $input['opponent'] = 'Synthetic opponent';
    $input['contacts'] = [['label' => 'PIC LX', 'value' => 'Internal', 'channel' => 'other'], ['label' => 'PIC Lawan', 'value' => 'External', 'channel' => 'other']];
    $this->postJson('/management/scrims', $input)->assertCreated();
    $match = ScrimMatch::sole();
    $url = '/management/scrims/'.$match->id;
    // A second manager can take over without reassignment or changing the PIC.
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $this->get($url)->assertOk();
    $input['status'] = 'PENDING';
    $input['version'] = $match->version;
    $input['games'] = [['game_number' => 1, 'side' => 'attack']];
    $this->putJson($url, $input)->assertOk();
    // A stale edit cannot overwrite the other manager's changes.
    $this->actingAs($creator)->putJson($url, $input)->assertSessionHasErrors('version');
    $this->assertDatabaseCount('calendar_events', 1);
    expect($match->refresh()->games()->count())->toBe(1);
    $this->post($url.'/confirm', ['version' => $match->version])->assertSessionHasNoErrors();
    $this->get('/')->assertInertia(fn ($page) => $page->has('upcomingEvents', 1));
    $this->postJson($url.'/cancel', ['version' => $match->refresh()->version])->assertOk();
    $this->get($url)->assertNotFound();
    $this->get('/calendar?date='.substr($input['open_room_at'], 0, 10))->assertInertia(fn ($page) => $page->has('events', 0));
    $this->get('/scrims?tab=all')->assertInertia(fn ($page) => $page->where('matches.total', 0));
    $this->get('/')->assertInertia(fn ($page) => $page->has('upcomingEvents', 0));
    $this->assertDatabaseHas('activity_logs', ['action' => 'scrim.cancel']);
})->with(['warfare', 'detonation']);

it('schedules Zenaf with only the LX PIC and records the actual games at room close', function (int $played, ?string $opponent) {
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $input = [
        'division_id' => Division::where('slug', 'operation')->sole()->id,
        'status' => 'CONFIRMED', 'open_room_at' => '2028-01-01T19:00', 'ends_at' => '2028-01-01T20:00',
        'negotiation_notes' => 'Private notes', 'opponent' => $opponent,
    ];
    $this->postJson('/management/scrims', $input)->assertSessionHasErrors('contacts');
    $input['contacts'] = [['label' => 'PIC LX', 'value' => 'Internal', 'channel' => 'other']];
    $this->postJson('/management/scrims', $input)->assertCreated();
    $match = ScrimMatch::sole();
    $this->put('/management/scrims/'.$match->id.'/schedule', [
        'version' => $match->version, 'timezone' => 'Asia/Jakarta',
        'open_room_at' => '2028-01-01T19:00', 'ends_at' => '2028-01-01T20:00',
        'start_game_at' => '2028-01-01T19:30', 'override_reason' => 'Manual',
    ])->assertSessionHasErrors('start_game_at');
    expect($match->series_kind)->toBe('zenaf')->and($match->series_count)->toBe(0)
        ->and($match->negotiation_notes)->toBe('Private notes')
        ->and($match->calendar_event_id)->not->toBeNull();

    expect($match->opponent)->toBe($opponent)->and($match->contacts()->sole()->label)->toBe('PIC LX');
    $url = '/management/scrims/'.$match->id.'/results';
    $this->putJson($url, ['version' => $match->version, 'games' => [['game_number' => 1, 'points' => 1, 'placement' => 7]]])->assertUnprocessable();
    $games = array_map(fn ($n) => ['game_number' => $n, 'points' => 4, 'placement' => 6], range(1, $played));
    $this->putJson($url, ['version' => $match->version, 'games' => $games])->assertOk()->assertJsonPath('series_count', $played)->assertJsonPath('record.points', 4 * $played);
    $this->postJson($url.'/finalize', ['version' => $match->refresh()->version])->assertOk()->assertJsonPath('finalized', true);
})->with([[4, null], [9, 'Tim A, Tim B']]);
