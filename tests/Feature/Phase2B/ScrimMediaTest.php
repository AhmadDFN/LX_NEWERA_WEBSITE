<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->manager = User::factory()->create(['role' => 'management']);
    $this->attrs = ['division_id' => Division::where('slug', 'warfare')->firstOrFail()->id, 'status' => 'BID', 'version' => 1, 'opponent' => 'Synthetic'];
    $this->url = '/management/scrims/'.ScrimMatch::create($this->attrs)->id.'/media';
});

it('stores only a private WebP and audits scoped access', function () {
    $data = $this->actingAs($this->manager)->postJson($this->url, ['file' => UploadedFile::fake()->image('secret.png')])
        ->assertCreated()->assertDontSee('secret')->assertDontSee('path')->json('data');
    $this->getJson($this->url)->assertOk()->assertJsonPath('data.0.id', $data['id']);
    $bytes = $this->get($data['download_url'])->assertOk()->assertDownload()->assertHeader('X-Content-Type-Options', 'nosniff')->getContent();
    expect(getimagesizefromstring($bytes)['mime'])->toBe('image/webp');
    Storage::disk('local')->assertExists(ScrimMedia::first()->path);
    $this->assertDatabaseHas('activity_logs', ['action' => 'scrim.media.upload']);
    $this->assertDatabaseHas('activity_logs', ['action' => 'scrim.media.download']);
    $this->getJson('/management/scrims/'.ScrimMatch::create($this->attrs)->id.'/media/'.$data['id'].'/download')->assertNotFound();
    $this->withSession(['view_as' => 'user'])->getJson($data['download_url'])->assertForbidden();
});

it('denies members and guests', function () {
    $this->getJson($this->url)->assertRedirect();
    $this->actingAs(User::factory()->create(['role' => 'user']))->getJson($this->url)->assertForbidden();
    $this->postJson($this->url, [])->assertForbidden();
});

it('rejects invalid media and game references without storing files', function () {
    $this->actingAs($this->manager);
    foreach ([['file' => UploadedFile::fake()->createWithContent('image.png', 'not an image')], ['file' => UploadedFile::fake()->image('big.jpg', 5000, 2)], ['file' => UploadedFile::fake()->image('ok.png'), 'game_id' => 999], ['vod_url' => 'https://youtube.com.example.org/watch?v=abcdefghijk']] as $payload) {
        $this->postJson($this->url, $payload)->assertUnprocessable();
    }
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
    $this->assertDatabaseCount('scrim_media', 0);
});

it('stores validated video links without exposing a download', function () {
    $url = 'https://youtu.be/abcdefghijk';
    $this->actingAs($this->manager)->postJson($this->url, ['vod_url' => $url])->assertCreated()->assertJsonPath('data.vod_url', $url)->assertJsonPath('data.download_url', null);
    $this->getJson($this->url.'/'.ScrimMedia::first()->id.'/download')->assertNotFound();
});

it('filters approved items and rechecks access on every attachment request', function () {
    $match = ScrimMatch::firstOrFail();
    $match->update(['status' => 'COMPLETED']);
    $member = User::factory()->create(['role' => 'user']);
    $base = "/scrims/{$match->id}/media";
    $this->getJson($base)->assertRedirect();
    $this->actingAs($member)->getJson($base)->assertForbidden();
    $this->assertDatabaseCount('scrim_media', 0);
    $item = $this->actingAs($this->manager)->postJson($this->url, ['file' => UploadedFile::fake()->image('photo.png')])
        ->assertCreated()->assertJsonPath('data.visibility', 'PRIVATE')->json('data.id');
    $vod = $this->postJson($this->url, ['vod_url' => 'https://youtu.be/abcdefghijk'])->assertCreated()->json('data.id');
    $this->getJson($this->url.'?kind=vod&visibility=PRIVATE')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $vod);
    $change = $this->url."/$item/visibility";
    $download = $base."/$item/download";
    $this->actingAs($member)->getJson($base)->assertForbidden();
    $this->getJson($download)->assertForbidden();
    $this->actingAs($this->manager)->getJson($base)->assertJsonCount(0, 'data');
    $approve = ['visibility' => 'MEMBER_VISIBLE'];
    $this->actingAs($this->manager)->patchJson($change, $approve)->assertOk();
    $this->actingAs($member)->getJson($base)->assertForbidden();
    $this->getJson($download)->assertForbidden();
    $event = CalendarEvent::create([
        'title' => 'Synthetic', 'category' => 'scrim', 'division_id' => $match->division_id,
        'starts_at' => now()->subHour(), 'ends_at' => now(), 'status' => 'completed',
        'created_by' => $this->manager->id, 'version' => 1,
    ]);
    $match->forceFill(['calendar_event_id' => $event->id])->save();
    $this->getJson($base)->assertOk()->assertJsonPath('data.0.id', $item);
    $this->actingAs($this->manager)->getJson($base)->assertJsonCount(1, 'data')->assertJsonPath('data.0.download_url', $download)->assertDontSee('abcdefghijk')->assertDontSee('path');
    $this->get($download)->assertOk();
    $this->actingAs($member)->get($download)->assertDownload();
    $this->actingAs($this->manager)->patchJson($change, ['visibility' => 'PRIVATE'])->assertOk();
    $this->actingAs($member)->getJson($download)->assertNotFound();
    $this->actingAs($this->manager)->patchJson($this->url."/$vod/visibility", $approve)->assertOk();
    $this->actingAs($member)->getJson($base.'?kind=vod')->assertJsonPath('data.0.id', $vod);
    $this->actingAs($this->manager)->patchJson($this->url."/$vod/visibility", ['visibility' => 'ARCHIVED'])->assertOk();
    $this->actingAs($member)->getJson($base)->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('activity_logs', ['action' => 'scrim.media.visibility']);
});
