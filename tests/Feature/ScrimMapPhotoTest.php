<?php

use App\Models\ScrimMap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('lets any manager replace the map image while protecting stale edits and private files', function (string $slug) {
    $disk = Storage::fake('local');
    $map = ScrimMap::whereSlug($slug)->sole();
    $index = '/management/scrims/maps';
    $url = $index.'/'.$map->id;
    $manager = fn () => User::factory()->create(['role' => 'management']);
    $image = fn () => UploadedFile::fake()->image('room.jpg', 1200, 600);
    $this->actingAs($manager())->get($index)->assertInertia(fn ($page) => $page->has('maps', 17));
    $this->from($index)->post($url, ['previous' => null, 'file' => $image()])->assertSessionHasNoErrors()->assertRedirect($index);
    $first = $map->refresh()->photoUrl();
    $this->get('/management/scrims/builder')->assertInertia(fn ($page) => $page
        ->where('builder.maps', fn ($maps) => collect($maps)->firstWhere('id', $map->id)['photo'] === $first));
    $this->get($first)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->assertSame(960, getimagesizefromstring($disk->get($disk->allFiles()[0]))[0]);
    $this->actingAs(User::factory()->create(['role' => 'user']))->get($index)->assertForbidden();
    $this->get($first)->assertForbidden();
    $this->post($url, ['previous' => $first, 'file' => $image()])->assertForbidden();
    $this->delete($url, ['previous' => $first])->assertForbidden();
    $this->actingAs($manager())->post($url, ['previous' => $first, 'file' => UploadedFile::fake()->create('test.txt', 1, 'text/plain')])->assertSessionHasErrors('file');
    $this->get($first)->assertOk();
    $this->post($url, ['previous' => $first, 'file' => $image()])->assertSessionHasNoErrors();
    $next = $map->refresh()->photoUrl();
    expect($next)->not->toBe($first);
    $this->get($first)->assertNotFound();
    $this->post($url, ['previous' => $first, 'file' => $image()])->assertSessionHasErrors('file');
    $this->get($next)->assertOk();
    expect($disk->allFiles())->toHaveCount(1);
    $this->delete($url, ['previous' => $next])->assertSessionHasNoErrors();
    expect($disk->allFiles())->toBeEmpty()->and($map->refresh()->photoUrl())->toBeNull();
    $this->assertDatabaseHas('activity_logs', ['action' => 'scrim.map.photo', 'subject_id' => $map->id]);
})->with(['ascension', 'transit']);
