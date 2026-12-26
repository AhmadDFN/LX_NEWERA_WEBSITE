<?php

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('opens the saved pending match and updates one official calendar projection', function () {
    $response = $this->actingAs(User::factory()->create(['role' => 'management']))->post('/management/scrims', ['division_id' => Division::where('slug', 'warfare')->firstOrFail()->id, 'status' => 'PENDING', 'opponent' => 'Test', 'series_kind' => 'fixed', 'series_count' => 2]);
    $match = ScrimMatch::sole();
    $url = route('management.scrims.show', ['match' => $match->id, 'step' => 'schedule']);
    $response->assertRedirect($url);
    expect($match->calendar_event_id)->toBeNull();
    foreach ([1, 2] as $version) {
        $this->from($url)->put('/management/scrims/'.$match->id.'/schedule', ['version' => $version, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2027-01-01T19:00', 'ends_at' => '2027-01-01T2'.$version.':00'])->assertSessionHasNoErrors()->assertRedirect($url);
    }
    expect($match->refresh()->calendar_event_id)->not->toBeNull();
    $this->assertDatabaseCount('calendar_events', 1);
    $this->assertDatabaseCount('scrim_matches', 1);
});
