<?php

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use App\Services\GovernanceRules;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->parse('2026-12-31 16:51 UTC'));
    $this->match = ScrimMatch::create(['division_id' => Division::where('slug', 'warfare')->firstOrFail()->id, 'status' => 'CONFIRMED', 'version' => 1]);
    $this->manager = User::factory()->create(['role' => 'management']);
    $this->path = '/management/scrims/'.$this->match->id;
    $this->payload = ['version' => 1, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2026-12-31T23:50', 'ends_at' => '2027-01-01T00:40'];
});

it('rejects automatic starts at the end but accepts an audited shorter override', function () {
    $data = ['ends_at' => '2027-01-01T00:05'] + $this->payload;
    $this->actingAs($this->manager)->put($this->path.'/schedule', $data)->assertSessionHasErrors('start_game_at');
    $data['start_game_at'] = '2026-12-31T23:58';
    $this->put($this->path.'/schedule', $data)->assertSessionHasErrors('override_reason');
    $this->putJson($this->path.'/schedule', $data + ['override_reason' => 'Jadwal ringkas'])->assertOk();
    expect($this->match->refresh()->start_interval_minutes)->toBe(15)
        ->and(ActivityLog::where('action', 'scrim.start_game_override')->sole()->changes['after']['reason'])->toBe('Jadwal ringkas');
});

it('keeps effective time and deadline after rule changes and rejects member edits', function () {
    $rules = ['interval' => 25, 'deadline' => 'start_game'] + GovernanceRules::DEFAULTS;
    DB::table('governance_versions')->insert(['version' => 1, 'rules' => json_encode($rules), 'created_at' => now()]);
    $this->actingAs($this->manager)->putJson($this->path.'/schedule', $this->payload)->assertOk();
    DB::table('governance_versions')->insert(['version' => 2, 'rules' => json_encode(GovernanceRules::DEFAULTS), 'created_at' => now()]);
    $this->actingAs(User::factory()->create())->get('/scrims')->assertInertia(fn (Assert $page) => $page
        ->where('matches.data.0.start_game_wib', '00:15')->where('matches.data.0.rsvp.counts.IN', 0));
    $this->putJson($this->path.'/rsvp-deadline', ['version' => 2, 'reason' => 'Tidak diizinkan'])->assertForbidden();
});

it('extends RSVP through midnight only until effective start with version checks', function () {
    $this->actingAs($this->manager)->putJson($this->path.'/schedule', $this->payload)->assertOk();
    $url = route('scrims.rsvp', $this->match);
    $this->postJson($url, ['status' => 'IN'])->assertForbidden();
    $data = ['version' => 2, 'reason' => 'Tambahan waktu'];
    $this->putJson($this->path.'/rsvp-deadline', $data)->assertOk();
    $this->put($this->path.'/rsvp-deadline', $data)->assertSessionHasErrors('version');
    $this->postJson($url, ['status' => 'IN'])->assertRedirect();
    expect(ActivityLog::where('action', 'scrim.rsvp_extended')->sole()->changes['after']['reason'])->toBe('Tambahan waktu');
    $this->travelTo(now()->parse('2026-12-31 17:05 UTC'));
    $this->postJson($url, ['status' => 'OUT'])->assertForbidden();
});
