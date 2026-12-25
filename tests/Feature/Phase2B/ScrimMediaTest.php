<?php

use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (! Route::has('scrim.media.index')) {
        Route::middleware(['web', 'auth'])->group(base_path('routes/scrim_media.php'));
        Route::getRoutes()->refreshNameLookups();
    }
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
