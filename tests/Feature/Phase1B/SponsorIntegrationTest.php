<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('stores sponsor uploads privately and serves only active logos', function () {
    Storage::fake('local');
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/content/sponsors', [
        'name' => 'QA Partner', 'description' => 'QA description', 'is_active' => false,
        'logo_upload' => UploadedFile::fake()->image('logo.png'),
    ])->assertSessionHasNoErrors();
    $sponsor = DB::table('sponsors')->sole();
    expect($sponsor->description)->toBe('QA description');
    expect($sponsor->logo_path)->toStartWith('sponsor-logos/');
    Storage::disk('local')->assertExists($sponsor->logo_path);
    $url = '/'.$sponsor->logo_path;
    $this->get($url)->assertNotFound();
    $this->post('/management/content/sponsors/'.$sponsor->id, ['name' => 'QA Partner', 'logo_path' => $sponsor->logo_path, 'is_active' => true])->assertSessionHasNoErrors();
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('sponsors.0.logoUrl', url($url))->where('sponsors.0.description', 'QA description'));
    $this->post('/management/content/sponsors/'.$sponsor->id, ['name' => 'QA Partner', 'logo_path' => $sponsor->logo_path, 'is_active' => false])->assertSessionHasNoErrors();
    $this->get($url)->assertNotFound();
    $before = Storage::disk('local')->allFiles();
    $this->post('/management/content/sponsors/999999', [
        'name' => 'Missing', 'is_active' => true, 'logo_upload' => UploadedFile::fake()->image('logo.png'),
    ])->assertNotFound();
    expect(Storage::disk('local')->allFiles())->toBe($before);
    foreach (['http://example.test/logo.png', 'javascript:alert(1)', '//example.test/logo.png', 'images/../secret.png'] as $path) {
        $this->post('/management/content/sponsors', ['name' => 'Invalid', 'is_active' => true, 'logo_path' => $path])->assertSessionHasErrors('logo_path');
    }
});

it('accepts bundled certificate evidence without accepting arbitrary local paths', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/content/achievements', ['title' => 'QA result', 'source_url' => '/certificates/sss_kage_web.png', 'is_verified' => true])->assertSessionHasNoErrors();
    foreach (['/certificates/missing.png', '/certificates/../secret.png', '/storage/private.png'] as $source) {
        $this->post('/management/content/achievements', ['title' => 'Invalid', 'source_url' => $source, 'is_verified' => true])->assertSessionHasErrors('source_url');
    }
});

it('keeps sponsor content available before the description migration', function () {
    Schema::table('sponsors', fn ($table) => $table->dropColumn('description'));
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/management/content')->assertInertia(fn (Assert $page) => $page->where('sponsorDescriptionAvailable', false));
    $this->post('/management/content/sponsors', ['name' => 'QA Partner', 'is_active' => true])->assertSessionHasNoErrors();
    $this->post('/management/content/sponsors', ['name' => 'QA Partner', 'description' => 'Not yet available', 'is_active' => true])->assertSessionHasErrors('description');
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('sponsors.0.name', 'QA Partner'));
    $migration = require database_path('migrations/2026_12_08_000001_add_description_to_sponsors.php');
    $migration->up();
    $migration->up();
    expect(Schema::hasColumn('sponsors', 'description'))->toBeTrue();
    expect(DB::table('sponsors')->sole()->name)->toBe('QA Partner');
});
