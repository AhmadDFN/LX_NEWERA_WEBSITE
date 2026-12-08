<?php

use App\Models\ActivityLog;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function personalRosterPayload(array $overrides = []): array
{
    return array_replace([
        'ign' => 'Updated IGN',
        'province' => 'Private province',
        'city' => 'Private city',
        'primary_role' => 'Medic',
        'secondary_roles' => ['Recon'],
        'is_vehicle_user' => true,
        'vehicle_specialties' => ['Helicopter'],
        'publish_consent' => false,
    ], $overrides);
}

it('projects and updates only the linked personal profile without exposing private fields publicly', function () {
    $user = User::factory()->create(['role' => 'management']);
    $other = User::factory()->create();
    $profile = $user->playerProfile()->create(['ign' => 'Own IGN', 'pathway' => 'competitive', 'title' => 'Staff', 'staff_display_order' => 20]);
    $profile->gameAccounts()->create(['game_slug' => 'delta-force', 'account_uid' => 'private-uid']);
    $otherProfile = $other->playerProfile()->create(['ign' => 'Other IGN', 'pathway' => 'casual']);
    $this->actingAs($user)->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->component('settings/Profile')->where('profile.username', $user->username)->where('profile.role', 'management')
        ->where('rosterProfile.ign', 'Own IGN')->where('rosterProfile.uid', 'private-uid')
        ->where('rosterProfile.title', 'Staff')->missing('rosterProfile.user_id')->missing('rosterProfile.is_ladies')->missing('rosterProfile.avatar_path'));
    $this->post('/settings/roster-profile', personalRosterPayload())->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
    expect($profile->fresh()->ign)->toBe('Updated IGN')->and($profile->fresh()->city)->toBe('Private city')
        ->and($profile->fresh()->staff_display_order)->toBe(20)->and($profile->fresh()->pathway)->toBe('competitive')
        ->and($profile->fresh()->gameAccounts()->sole()->account_uid)->toBe('private-uid')
        ->and($otherProfile->fresh()->ign)->toBe('Other IGN');
    $log = ActivityLog::where('action', 'profile.self_update')->sole();
    expect($log->actor_user_id)->toBe($user->id)->and($log->changes['after']['changed_fields'])->toContain('city');
    expect(json_encode($log->changes))->not->toContain('Private city', 'private-uid');
    foreach (['user_id' => $other->id, 'role' => 'superadmin', 'status' => 'inactive', 'pathway' => 'casual', 'title' => 'Leader', 'staff_division' => 'Other', 'staff_display_order' => 1, 'staff_is_leader' => true, 'account_uid' => 'different', 'placements' => [], 'is_ladies' => true] as $field => $value) {
        $this->post('/settings/roster-profile', personalRosterPayload([$field => $value]))->assertForbidden();
    }
    $this->post('/settings/roster-profile', personalRosterPayload(['ign' => 'Other IGN']))->assertSessionHasErrors('ign');
    $this->post('/settings/roster-profile', personalRosterPayload(['publish_consent' => true]))->assertSessionHasErrors('consent_confirmed');
    $this->post('/settings/roster-profile', personalRosterPayload(['publish_consent' => true, 'consent_confirmed' => true]))->assertSessionHasNoErrors();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('management.members.0.nick', 'Updated IGN')
        ->missing('management.members.0.city')->missing('management.members.0.uid'));
    $this->post('/settings/roster-profile', personalRosterPayload())->assertSessionHasNoErrors();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('management.members', 0));
    $this->withSession(['view_as' => 'user'])->post('/settings/roster-profile', personalRosterPayload())->assertForbidden();
});

it('does not create a profile for an unlinked account and protects private avatars', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $other = User::factory()->create();
    $path = 'roster-avatars/'.Str::uuid().'.webp';
    Storage::disk('local')->put($path, 'private fixture');
    $profile = $user->playerProfile()->create(['ign' => 'Own IGN', 'pathway' => 'casual', 'avatar_path' => $path, 'publish_consent' => false]);
    $this->get('/settings/profile/avatar')->assertRedirect(route('login'));
    $this->post('/settings/roster-profile', personalRosterPayload())->assertRedirect(route('login'));
    $this->actingAs($other)->get('/settings/profile')->assertInertia(fn (Assert $page) => $page->where('rosterProfile', null));
    $this->get('/settings/profile/avatar?v='.hash('sha256', $path))->assertNotFound();
    $this->post('/settings/roster-profile', personalRosterPayload())->assertNotFound();
    $this->assertDatabaseCount('player_profiles', 1);
    $this->actingAs($user)->get('/settings/profile/avatar')->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/'.$path)->assertNotFound();
    FeatureFlag::updateOrCreate(['key' => 'avatar_upload'], ['enabled' => false]);
    $this->post('/settings/roster-profile', personalRosterPayload(['avatar' => UploadedFile::fake()->image('new.png')]))->assertForbidden();
    FeatureFlag::updateOrCreate(['key' => 'avatar_upload'], ['enabled' => true]);
    $this->post('/settings/roster-profile', personalRosterPayload(['avatar' => UploadedFile::fake()->image('new.png')]))->assertSessionHasNoErrors();
    expect($profile->fresh()->avatar_path)->not->toBe($path);
    Storage::disk('local')->assertMissing($path);
    Storage::disk('local')->assertExists($profile->fresh()->avatar_path);
    $this->get('/'.$profile->fresh()->avatar_path)->assertNotFound();
});

it('reserves staff order changes to the superadmin editor', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $manager = User::factory()->create(['role' => 'management']);
    $profile = $manager->playerProfile()->create(['ign' => 'Staff IGN', 'pathway' => 'casual', 'staff_display_order' => 20]);
    $data = ['ign' => $profile->ign, 'pathway' => 'casual', 'publish_consent' => false, 'placements' => []];
    $this->actingAs($manager)->patch('/management/staff/'.$profile->id, $data + ['staff_display_order' => 99])->assertForbidden();
    $this->patch('/management/staff/'.$profile->id, $data)->assertSessionHasNoErrors();
    expect($profile->fresh()->staff_display_order)->toBe(20);
    $this->actingAs($owner)->withSession(['view_as' => 'management'])->patch('/management/staff/'.$profile->id, $data + ['staff_display_order' => 99])->assertForbidden();
    $this->patch('/superadmin/accounts/'.$manager->id.'/profile', $data + ['status' => 'active', 'staff_display_order' => 99])->assertForbidden();
    $this->withSession(['view_as' => null])->patch('/superadmin/accounts/'.$manager->id.'/profile', $data + ['status' => 'active', 'staff_display_order' => 99])->assertSessionHasNoErrors();
    expect($profile->fresh()->staff_display_order)->toBe(99);
});

it('allows the real account form method override and audits only changed field names', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/settings/profile?_method=PATCH', ['name' => 'New account name', 'email' => 'private@example.com', 'current_password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
    $log = ActivityLog::where('action', 'account.self_update')->sole();
    expect($log->actor_user_id)->toBe($user->id)->and($log->changes['after']['changed_fields'])->toContain('email');
    expect(json_encode($log->changes))->not->toContain('private@example.com');
    $this->patch('/settings/profile', ['name' => 'New account name', 'email' => null, 'username' => 'changed'])->assertForbidden();
    expect($user->fresh()->username)->toBe($user->username);
});

it('preserves the edited 4 by 5 crop and requires publication confirmation on replacement', function () {
    Storage::fake('local');
    FeatureFlag::updateOrCreate(['key' => 'avatar_upload'], ['enabled' => true]);
    $user = User::factory()->create(['role' => 'management']);
    $old = 'roster-avatars/'.Str::uuid().'.webp';
    Storage::disk('local')->put($old, 'previous photo');
    $profile = $user->playerProfile()->create(['ign' => 'Own IGN', 'pathway' => 'casual', 'avatar_path' => $old, 'publish_consent' => true]);

    $payload = personalRosterPayload(['ign' => 'Own IGN', 'publish_consent' => true, 'avatar' => UploadedFile::fake()->image('crop.png', 800, 1000)]);
    $this->actingAs($user)->post('/settings/roster-profile', $payload)->assertSessionHasErrors('consent_confirmed');
    expect($profile->fresh()->avatar_path)->toBe($old);
    Storage::disk('local')->assertExists($old);
    $this->post('/settings/roster-profile', $payload + ['consent_confirmed' => true])->assertSessionHasNoErrors();
    $path = $profile->fresh()->avatar_path;
    expect($path)->not->toBe($old);
    expect(getimagesizefromstring(Storage::disk('local')->get($path)))->toMatchArray([0 => 800, 1 => 1000, 2 => IMAGETYPE_WEBP]);
    Storage::disk('local')->assertMissing($old);
    $this->get('/settings/profile/avatar')->assertOk();
    $this->get('/'.$path)->assertOk();
    $this->post('/settings/roster-profile', personalRosterPayload(['ign' => 'Own IGN']))->assertSessionHasNoErrors();
    $this->get('/'.$path)->assertNotFound();
    $this->get('/settings/profile/avatar')->assertOk();
});
