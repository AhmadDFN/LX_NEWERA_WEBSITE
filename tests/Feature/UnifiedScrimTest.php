<?php

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('scopes both work queues and exposes scheduling only on match detail', function () {
    foreach (['warfare', 'detonation'] as $slug) {
        foreach (['BID', 'PENDING'] as $status) {
            $match = ScrimMatch::create(['division_id' => Division::where('slug', $slug)->firstOrFail()->id, 'version' => 1, 'status' => $status, 'opponent' => 'Test', 'open_room_at' => '2027-01-01 12:00:00', 'scheduled_ends_at' => '2027-01-01 14:00:00']);
        }
    }
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $this->get('/management/scrims?division=warfare')->assertInertia(fn (Assert $p) => $p->has('negotiations', 1));
    $this->get('/management/scrims/records?tab=matches&division=detonation&q=Previous&page=3&match='.$match->id)->assertInertia(fn (Assert $p) => $p->where('tab', 'matches')->has('records.data', 1)->where('records.data.0.open_room_at', '2027-01-01T19:00')->missing('records.data.0.negotiation_notes'));
    $this->get('/management/scrims/records?division=warfare')->assertInertia(fn (Assert $p) => $p->where('tab', 'records')->has('records.data', 2)->missing('records.data.0.open_room_at'));
});
it('keeps management tabs private', function () {
    $this->actingAs(User::factory()->create(['role' => 'user']))->get('/scrims?tab=matches')->assertInertia(fn (Assert $p) => $p->where('canManage', false)->has('negotiations', 0));
    $this->get('/management/scrims/records?tab=matches')->assertForbidden();
});
it('opens the saved pending match and updates one official calendar projection', function () {
    $response = $this->actingAs(User::factory()->create(['role' => 'management']))->post('/management/scrims', ['division_id' => Division::where('slug', 'warfare')->firstOrFail()->id, 'status' => 'PENDING', 'opponent' => 'Test', 'series_kind' => 'fixed', 'series_count' => 2]);
    $match = ScrimMatch::sole();
    $url = route('management.scrims.records', ['tab' => 'matches', 'match' => $match->id, 'division' => 'warfare']);
    $response->assertRedirect($url);
    expect($match->calendar_event_id)->toBeNull();
    foreach ([1, 2] as $version) {
        $this->from($url)->put('/management/scrims/'.$match->id.'/schedule', ['version' => $version, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2027-01-01T19:00', 'ends_at' => '2027-01-01T2'.$version.':00'])->assertSessionHasNoErrors()->assertRedirect($url);
    }
    expect($match->refresh()->calendar_event_id)->not->toBeNull();
    $this->assertDatabaseCount('calendar_events', 1);
    $this->assertDatabaseCount('scrim_matches', 1);
});
