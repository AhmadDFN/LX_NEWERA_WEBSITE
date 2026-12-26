<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps a private VOD private when management finalizes the series', function () {
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $match = ScrimMatch::create([
        'division_id' => Division::where('slug', 'warfare')->firstOrFail()->id,
        'status' => 'CONFIRMED', 'series_kind' => 'bo', 'series_count' => 3,
    ]);
    $base = "/scrims/{$match->id}";
    $admin = '/management'.$base;
    $id = $this->postJson($admin.'/media', ['vod_url' => 'https://youtu.be/abcdefghijk'])
        ->assertCreated()->assertJsonPath('data.visibility', 'PRIVATE')->json('data.id');
    $this->putJson($admin.'/results', ['version' => 1, 'games' => [
        ['game_number' => 1, 'winner' => 'lx'], ['game_number' => 2, 'winner' => 'lx'],
    ]])->assertOk();
    $this->postJson($admin.'/results/finalize', ['version' => 2])->assertOk()->assertJsonPath('finalized', true);
    $this->assertDatabaseHas('scrim_media', ['id' => $id, 'visibility' => 'PRIVATE', 'approved_at' => null]);
    $event = CalendarEvent::create([
        'title' => 'Synthetic', 'category' => 'scrim', 'division_id' => $match->division_id,
        'starts_at' => now()->subHour(), 'ends_at' => now(), 'status' => 'completed',
        'created_by' => auth()->id(), 'version' => 1,
    ]);
    $match->refresh()->forceFill(['calendar_event_id' => $event->id])->save();
    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->getJson($base.'/media?kind=vod')->assertOk()->assertJsonCount(0, 'data')->assertDontSee('abcdefghijk');
});
