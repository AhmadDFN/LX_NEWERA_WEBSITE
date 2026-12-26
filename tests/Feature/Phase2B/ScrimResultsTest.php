<?php

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (! Route::has('management.scrims.results.show')) {
        Route::middleware(['web', 'auth'])->group(base_path('routes/scrim_results.php'));
    }
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $this->match = ScrimMatch::create(['division_id' => Division::where('slug', 'warfare')->firstOrFail()->id, 'status' => 'CONFIRMED', 'series_kind' => 'bo', 'series_count' => 3]);
    $this->url = "/management/scrims/{$this->match->id}/results";
    $this->body = ['version' => 1, 'games' => [['game_number' => 1, 'winner' => 'lx'], ['game_number' => 2, 'winner' => 'lx']]];
});

it('closes at majority and preserves revisions on correction', function () {
    $this->getJson($this->url)->assertOk()->assertJsonPath('games.0.status', 'pending');
    $this->putJson($this->url, $this->body)->assertOk()->assertJsonPath('status', 'COMPLETED')->assertJsonPath('games.2.status', 'not_played')->assertJsonPath('record.wins', 2);
    $this->putJson($this->url, $this->body)->assertConflict();
    $body = $this->body;
    $body['version'] = 2;
    $body['games'][0]['winner'] = 'opponent';
    $this->putJson($this->url, $body)->assertUnprocessable();
    $body['games'][] = ['game_number' => 3, 'winner' => 'opponent'];
    $this->putJson($this->url, $body)->assertUnprocessable()->assertJsonValidationErrors('reason');
    $body['reason'] = 'Koreksi bukti';
    $this->putJson($this->url, $body)->assertOk()->assertJsonPath('record.losses', 2);
    $this->getJson($this->url)->assertJsonPath('version', 3)->assertJsonPath('games.2.winner', 'opponent');
    $this->assertDatabaseCount('scrim_result_revisions', 2);
});

it('publishes a saved version once and keeps an audit trail', function () {
    $this->putJson($this->url, $this->body)->assertOk()->assertJsonPath('finalized', false);
    $url = $this->url.'/finalize';
    $this->postJson($url, ['version' => 1])->assertConflict();
    $this->postJson($url, ['version' => 2])->assertOk()->assertJsonPath('finalized', true);
    $this->postJson($url, ['version' => 2])->assertConflict();
    $this->getJson($this->url.'/history')->assertOk()->assertJsonPath('data.0.version', 2);
    $this->actingAs(User::factory()->create(['role' => 'user']))->postJson($url, ['version' => 2])->assertForbidden();
    $this->getJson($this->url.'/history')->assertForbidden();
});

it('rejects extra games and unauthorized requests', function () {
    $body = $this->body;
    $body['games'][] = ['game_number' => 3, 'winner' => 'lx'];
    $this->putJson($this->url, $body)->assertUnprocessable();
    $this->actingAs(User::factory()->create(['role' => 'user']))->getJson($this->url)->assertForbidden();
    $this->putJson($this->url, $this->body)->assertForbidden();
    $this->assertDatabaseCount('scrim_result_revisions', 0);
});

it('keeps fixed games pending without inventing scores', function () {
    $this->match->update(['series_kind' => 'fixed']);
    $this->putJson($this->url, $this->body)->assertOk()->assertJsonPath('status', 'LIVE')->assertJsonPath('games.2.status', 'pending');
});

it('requires mode specific metrics', function ($mode, $metrics, $wins) {
    $this->match->update(['division_id' => Division::where('slug', $mode)->firstOrFail()->id, 'series_kind' => 'fixed', 'series_count' => 1]);
    $this->putJson($this->url, ['version' => 1, 'games' => [['game_number' => 1, 'winner' => 'lx']]])->assertUnprocessable();
    $this->putJson($this->url, ['version' => 1, 'games' => [['game_number' => 1] + $metrics]])->assertOk()->assertJsonPath('record.wins', $wins)->assertJsonPath('status', 'COMPLETED');
})->with([['operation', ['placement' => 2, 'points' => 0], 0], ['detonation', ['lx_rounds' => 8, 'opponent_rounds' => 4], 1]]);
