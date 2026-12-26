<?php

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use App\Services\GovernanceRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Http::fake();
    $this->travelTo(now()->parse('2026-12-31 16:51 UTC'));
    $this->match = ScrimMatch::create(['division_id' => Division::where('slug', 'warfare')->firstOrFail()->id, 'status' => 'CONFIRMED', 'version' => 1]);
    $this->manager = User::factory()->create(['role' => 'management']);
    $this->path = '/management/scrims/'.$this->match->id;
    $this->payload = ['version' => 1, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2026-12-31T23:50', 'ends_at' => '2027-01-01T00:40'];
});

it('uses the override rather than the default interval at the RSVP boundary', function () {
    $rules = ['interval' => 25, 'deadline' => 'start_game'] + GovernanceRules::DEFAULTS;
    DB::table('governance_versions')->insert(['version' => 1, 'rules' => json_encode($rules), 'created_at' => now()]);
    $this->actingAs($this->manager)->putJson($this->path.'/schedule', $this->payload + [
        'start_game_at' => '2027-01-01T00:02', 'override_reason' => 'Batas pertandingan',
    ])->assertOk();
    $this->get('/scrims')->assertInertia(fn (Assert $page) => $page->where('matches.data.0.start_game_wib', '00:02'));
    $url = route('scrims.rsvp', $this->match);
    $this->travelTo(now()->parse('2026-12-31 17:01:59 UTC'));
    $this->postJson($url, ['status' => 'IN'])->assertRedirect();
    $this->travel(1)->seconds();
    $this->postJson($url, ['status' => 'OUT'])->assertForbidden();
    Http::assertNothingSent();
});
