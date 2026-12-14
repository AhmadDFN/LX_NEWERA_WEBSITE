<?php

use App\Models\User;
use App\Services\AllianceCampaigns;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('adds campaign tables without changing existing sponsor records', function () {
    DB::table('sponsors')->insert(['name' => 'Existing partner', 'logo_path' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    expect(Schema::hasTable('alliance_campaigns'))->toBeTrue()
        ->and(Schema::hasTable('alliance_settings'))->toBeTrue();
    $this->assertDatabaseHas('sponsors', ['name' => 'Existing partner']);
});

it('safely returns no alliance projection if its additive schema is missing', function () {
    Schema::drop('alliance_settings');
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('allianceCampaign', null));
});

it('lets management edit campaign drafts and enforces optimistic versions', function () {
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    $payload = alliancePayload($sponsor);

    $this->actingAs($manager)->get('/management/alliance/campaigns')->assertInertia(fn (Assert $page) => $page
        ->component('admin/AllianceCampaigns')->has('campaigns', 0)->has('partners', 1));
    $this->post('/management/alliance/campaigns', $payload)->assertSessionHasNoErrors();
    $campaign = DB::table('alliance_campaigns')->sole();
    expect($campaign->post_id)->toBe('7718034632498761012')->and($campaign->version)->toBe(1);
    expect($campaign->source_url)->toBe('https://www.tiktok.com/@lxe_team/video/7718034632498761012');
    $this->patch('/management/alliance/campaigns/'.$campaign->id, array_replace($payload, ['version' => 1, 'title' => 'Updated']))->assertSessionHasNoErrors();
    $this->patch('/management/alliance/campaigns/'.$campaign->id, array_replace($payload, ['version' => 1]))->assertSessionHasErrors('version');
    $this->assertDatabaseHas('activity_logs', ['module' => 'alliance', 'action' => 'campaign.update', 'actor_user_id' => $manager->id]);
});

it('validates exact TikTok post URLs without fetching user supplied URLs', function () {
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    foreach ([
        'http://www.tiktok.com/@lx/video/7718034632498761012',
        'https://tiktok.com.evil.test/@lx/video/7718034632498761012',
        'https://www.tiktok.com:443/@lx/video/7718034632498761012',
        'https://vm.tiktok.com/abc123',
        'https://www.tiktok.com/@lx/video/7718034632498761012"><script>alert(1)</script>',
    ] as $url) {
        $this->actingAs($manager)->post('/management/alliance/campaigns', alliancePayload($sponsor, ['source_url' => $url]))->assertSessionHasErrors('source_url');
    }
});

it('keeps draft, paused, expired, and inactive-partner campaigns out of the public projection', function () {
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/alliance/campaigns', alliancePayload($sponsor))->assertSessionHasNoErrors();
    $campaign = DB::table('alliance_campaigns')->sole();
    $this->actingAs($manager)->post('/management/alliance/campaigns/'.$campaign->id.'/published', ['version' => 1])->assertSessionHasNoErrors();
    $this->actingAs($manager)->post('/management/alliance/campaigns/'.$campaign->id.'/feature', ['version' => 2, 'settings_version' => 0])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('alliance_settings', ['featured_campaign_id' => $campaign->id]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('allianceCampaign.postId', '7718034632498761012')->missing('allianceCampaign.version')->missing('allianceCampaign.media_path'));
    $this->post('/management/alliance/campaigns/'.$campaign->id.'/paused', ['version' => 2])->assertSessionHasNoErrors();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('allianceCampaign', null));
    $this->post('/management/alliance/campaigns/'.$campaign->id.'/published', ['version' => 3])->assertSessionHasNoErrors();
    DB::table('sponsors')->where('id', $sponsor)->update(['is_active' => false]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('allianceCampaign', null));
});

it('stores WIB publication windows in UTC and applies inclusive start and exclusive end boundaries', function () {
    Carbon::setTestNow('2026-12-12 16:59:00 UTC');
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    $payload = alliancePayload($sponsor, ['starts_at' => '2026-12-13T00:00', 'ends_at' => '2026-12-13T01:00']);
    $this->actingAs($manager)->post('/management/alliance/campaigns', $payload)->assertSessionHasNoErrors();
    $campaign = DB::table('alliance_campaigns')->sole();
    expect($campaign->starts_at)->toStartWith('2026-12-12 17:00:00')->and($campaign->ends_at)->toStartWith('2026-12-12 18:00:00');
    $this->post('/management/alliance/campaigns/'.$campaign->id.'/published', ['version' => 1])->assertSessionHasNoErrors();
    $this->actingAs($manager)->post('/management/alliance/campaigns/'.$campaign->id.'/feature', ['version' => 2, 'settings_version' => 0])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('alliance_settings', ['featured_campaign_id' => $campaign->id]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('allianceCampaign', null));

    Carbon::setTestNow('2026-12-12 17:00:00 UTC');
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('allianceCampaign.postId', '7718034632498761012'));
    Carbon::setTestNow('2026-12-12 18:00:00 UTC');
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('allianceCampaign', null));
    Carbon::setTestNow();
});

it('keeps uploaded campaign media private until publication and serves only the selected eligible image', function () {
    Storage::fake('local');
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/alliance/campaigns', alliancePayload($sponsor, [
        'media_kind' => 'image', 'source_url' => '', 'media_upload' => UploadedFile::fake()->image('approved.png', 900, 1600),
    ]))->assertSessionHasNoErrors();
    $campaign = DB::table('alliance_campaigns')->sole();
    expect($campaign->media_path)->toStartWith('alliance-media/');
    Storage::disk('local')->assertExists($campaign->media_path);
    $this->get('/alliance-media/'.$campaign->id)->assertNotFound();
    $this->actingAs($manager)->get('/management/alliance/campaigns/'.$campaign->id.'/media')->assertOk()->assertHeader('Content-Type', 'image/webp');
    $member = User::factory()->create(['role' => 'user']);
    $this->actingAs($member)->get('/management/alliance/campaigns/'.$campaign->id.'/media')->assertForbidden();
    $this->actingAs($manager)->post('/management/alliance/campaigns/'.$campaign->id.'/published', ['version' => 1])->assertSessionHasNoErrors();
    $this->actingAs($manager)->post('/management/alliance/campaigns/'.$campaign->id.'/feature', ['version' => 2, 'settings_version' => 0])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('alliance_settings', ['featured_campaign_id' => $campaign->id]);
    $mediaUrl = app(AllianceCampaigns::class)->publicSelection()['mediaUrl'];
    $this->get($mediaUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->get('/alliance-media/'.$campaign->id)->assertNotFound();
    DB::table('alliance_campaigns')->where('id', $campaign->id)->update(['publish_state' => 'paused']);
    $this->get($mediaUrl)->assertNotFound();
});

it('rejects invalid date ranges and image campaigns without approved media', function () {
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/alliance/campaigns', alliancePayload($sponsor, ['starts_at' => '2026-12-13T10:00', 'ends_at' => '2026-12-13T10:00']))->assertSessionHasErrors('ends_at');
    $this->post('/management/alliance/campaigns', alliancePayload($sponsor, ['media_kind' => 'image', 'source_url' => '']))->assertSessionHasErrors('media_upload');
    $this->assertDatabaseCount('alliance_campaigns', 0);
});

it('refuses to publish an image campaign whose private media file is missing', function () {
    Storage::fake('local');
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/alliance/campaigns', alliancePayload($sponsor, [
        'media_kind' => 'image', 'source_url' => '', 'media_upload' => UploadedFile::fake()->image('approved.png', 900, 1600),
    ]))->assertSessionHasNoErrors();
    $campaign = DB::table('alliance_campaigns')->sole();
    Storage::disk('local')->delete($campaign->media_path);

    $this->post('/management/alliance/campaigns/'.$campaign->id.'/published', ['version' => 1])->assertSessionHasErrors('media_upload');
    $this->assertDatabaseHas('alliance_campaigns', ['id' => $campaign->id, 'publish_state' => 'draft']);
});

it('blocks guest, member, and view-as user campaign mutations', function () {
    $member = User::factory()->create(['role' => 'user']);
    $this->get('/management/alliance/campaigns')->assertRedirect(route('login'));
    $this->actingAs($member)->get('/management/alliance/campaigns')->assertForbidden();
    $this->post('/management/alliance/campaigns', alliancePayload(1))->assertForbidden();
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->withSession(['view_as' => 'user'])->post('/management/alliance/campaigns', alliancePayload(1))->assertForbidden();
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $this->actingAs($owner)->withSession(['view_as' => 'user'])->get('/management/alliance/campaigns')->assertForbidden();
    $this->assertDatabaseCount('alliance_campaigns', 0);
});

it('keeps management mutations behind the existing privileged authentication gate', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    $manager = User::factory()->create(['role' => 'management', 'email_verified_at' => now()]);
    $this->actingAs($manager)->get('/management/alliance/campaigns')->assertForbidden();
    $this->post('/management/alliance/campaigns', alliancePayload(1))->assertForbidden();
    $this->assertDatabaseCount('alliance_campaigns', 0);
});

it('allows superadmin to manage and publish campaigns with original audit attribution', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'RAPS POINT', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $this->actingAs($owner)->post('/management/alliance/campaigns', alliancePayload($sponsor))->assertSessionHasNoErrors();
    $campaign = DB::table('alliance_campaigns')->sole();
    $this->post('/management/alliance/campaigns/'.$campaign->id.'/published', ['version' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('activity_logs', ['actor_user_id' => $owner->id, 'actor_role' => 'superadmin', 'action' => 'campaign.published']);
});

it('rejects a second manager selecting from an outdated shared selection', function () {
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'QA Partner', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $first = User::factory()->create(['role' => 'management']);
    $second = User::factory()->create(['role' => 'management']);
    $url = '/management/alliance/campaigns';
    $this->actingAs($first)->post($url, alliancePayload($sponsor))->assertSessionHasNoErrors();
    $this->actingAs($second)->post($url, alliancePayload($sponsor))->assertSessionHasNoErrors();
    [$a, $b] = DB::table('alliance_campaigns')->orderBy('id')->pluck('id')->all();
    foreach ([$a, $b] as $id) {
        $this->post("$url/$id/published", ['version' => 1])->assertSessionHasNoErrors();
    }
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('settingsVersion', 0)->where('featuredCampaignId', null));
    $selection = ['version' => 2, 'settings_version' => 0];
    $this->actingAs($first)->post("$url/$a/feature", $selection)->assertSessionHasNoErrors();
    $this->getJson('/alliance/featured')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('campaign.id', (string) $a)
        ->assertJsonMissingPath('campaign.media_path');
    $this->actingAs($second)->post("$url/$b/feature", $selection)->assertSessionHasErrors('selection');
    $this->assertDatabaseHas('alliance_settings', ['featured_campaign_id' => $a, 'version' => 1]);
    $this->post("$url/$b/feature", ['version' => 2, 'settings_version' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('alliance_settings', ['featured_campaign_id' => $b, 'version' => 2]);
});

it('replaces private images via spoofed PATCH and retires old public revisions without orphaning files', function () {
    Storage::fake('local');
    $sponsor = DB::table('sponsors')->insertGetId(['name' => 'QA Partner', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $manager = User::factory()->create(['role' => 'management']);
    $url = '/management/alliance/campaigns';
    $payload = fn (int $width) => alliancePayload($sponsor, [
        'media_kind' => 'image', 'source_url' => '', 'media_upload' => UploadedFile::fake()->image('qa.png', $width, 160),
    ]);
    $this->actingAs($manager)->post($url, $payload(90))->assertSessionHasNoErrors();
    $original = DB::table('alliance_campaigns')->sole();
    $url .= '/'.$original->id;
    $this->post($url.'/published', ['version' => 1])->assertSessionHasNoErrors();
    $this->post($url.'/feature', ['version' => 2, 'settings_version' => 0])->assertSessionHasNoErrors();
    $campaigns = app(AllianceCampaigns::class);
    $oldUrl = $campaigns->publicSelection()['mediaUrl'];
    $this->post($url, $payload(91) + ['_method' => 'PATCH', 'version' => 1])->assertSessionHasErrors('version');
    expect(Storage::disk('local')->allFiles())->toBe([$original->media_path]);
    $this->post($url, $payload(92) + ['_method' => 'PATCH', 'version' => 2])->assertSessionHasNoErrors();
    $replacement = DB::table('alliance_campaigns')->sole();
    expect($replacement->media_path)->not->toBe($original->media_path);
    expect(Storage::disk('local')->allFiles())->toBe([$replacement->media_path]);
    $this->get($oldUrl)->assertNotFound();
    $newUrl = $campaigns->publicSelection()['mediaUrl'];
    $this->get($newUrl)->assertOk();
    Storage::disk('local')->delete($replacement->media_path);
    $this->get($newUrl)->assertNotFound();
    expect($campaigns->publicSelection())->toBeNull();
    $this->post($url.'/archived', ['version' => 3])->assertSessionHasNoErrors();
    $this->post($url.'/published', ['version' => 4])->assertSessionHasErrors('state');
    $this->post($url, $payload(93) + ['_method' => 'PATCH', 'version' => 4])->assertSessionHasErrors('campaign');
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

function alliancePayload(int $sponsor, array $overrides = []): array
{
    return array_replace([
        'sponsor_id' => $sponsor,
        'title' => 'LX Ã— RAPS POINT',
        'media_kind' => 'tiktok',
        'source_url' => 'https://www.tiktok.com/@lxe_team/video/7718034632498761012',
        'placement' => 'featured',
        'priority' => 100,
        'starts_at' => null,
        'ends_at' => null,
    ], $overrides);
}
