<?php

use App\Models\ActivityLog;
use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function withOfficialLxSyntheticPortraits(Closure $test): void
{
    $original = database_path();
    $fixture = json_decode(File::get(database_path('data/lx-official-1b4.json')), true, flags: JSON_THROW_ON_ERROR);
    $directory = sys_get_temp_dir().'/lx-official-'.Str::uuid();
    File::ensureDirectoryExists($directory.'/data', 0700);
    try {
        $image = imagecreatetruecolor(20, 20);
        foreach ($fixture['staff'] as &$row) {
            $path = $directory.'/'.$row['file'];
            imagewebp($image, $path);
            $row['sha256'] = hash_file('sha256', $path);
        }
        unset($row);
        File::put($directory.'/data/lx-official-1b4.json', json_encode($fixture, JSON_THROW_ON_ERROR));
        app()->useDatabasePath($directory);
        $test($directory);
    } finally {
        app()->useDatabasePath($original);
        File::deleteDirectory($directory);
    }
}

it('previews and safely imports official data without creating accounts or overriding profile and publication decisions', function () {
    Storage::fake('local');
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $account = User::factory()->create(['username' => 'lylith', 'role' => 'management']);
    $profile = $account->playerProfile()->create([
        'ign' => 'Updated IGN', 'title' => 'Updated title', 'pathway' => 'competitive',
        'publish_consent' => true,
    ]);
    withOfficialLxSyntheticPortraits(function (string $directory) use ($owner, $profile): void {
        $this->artisan('lx:import-official', ['--portraits' => $directory, '--dry-run' => true])->assertSuccessful();
        expect(PlayerProfile::count())->toBe(1)->and(ActivityLog::count())->toBe(0);
        expect(Storage::disk('local')->allFiles())->toBe([]);

        $this->artisan('lx:import-official', ['--portraits' => $directory, '--apply' => true])->assertSuccessful();
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('player_profiles', 11);
        $this->assertDatabaseCount('achievements', 4);
        $this->assertDatabaseCount('legacy_entries', 3);
        $this->assertDatabaseCount('sponsors', 1);
        expect(ActivityLog::count())->toBe(19);
        expect($owner->playerProfile()->first()->ign)->toBe('iRzell`LX');
        expect($profile->fresh()->only('ign', 'title', 'pathway', 'publish_consent', 'avatar_path'))
            ->toBe(['ign' => 'Updated IGN', 'title' => 'Updated title', 'pathway' => 'competitive', 'publish_consent' => true, 'avatar_path' => null]);
        $leader = PlayerProfile::where('official_staff_key', 'ironfist')->sole();
        expect($leader->staff_is_leader)->toBeTrue()->and($leader->pathway)->toBe('competitive');
        $this->get('/'.$leader->avatar_path)->assertNotFound();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('management.leader', null)
            ->has('achievements', 4)->has('legacy', 3)->has('sponsors', 1));

        $leader->update(['title' => 'Owner edit', 'staff_display_order' => 55, 'publish_consent' => true]);
        DB::table('achievements')->where('official_key', 'achievement-1')->update(['title' => 'Reviewed title']);
        $this->artisan('lx:import-official', ['--portraits' => $directory, '--apply' => true])->assertSuccessful();
        expect($leader->fresh()->title)->toBe('Owner edit')->and(ActivityLog::count())->toBe(19);
        expect(Storage::disk('local')->allFiles('roster-avatars'))->toHaveCount(10);
        $this->get('/'.$leader->avatar_path)->assertOk();
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('management.leader.nick', 'IronFist`LX')->where('management.leader.role', 'Owner edit')
            ->where('management.leader.div', 'COMMAND')->where('achievements.0.title', 'Reviewed title'));
    });
});

it('rolls back metadata and removes private writes when an original portrait is missing', function () {
    Storage::fake('local');
    User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    withOfficialLxSyntheticPortraits(function (string $directory): void {
        File::delete($directory.'/Asa.webp');
        $this->artisan('lx:import-official', ['--portraits' => $directory, '--apply' => true])->assertFailed();
        expect(PlayerProfile::count())->toBe(0)->and(ActivityLog::count())->toBe(0);
        expect(Storage::disk('local')->allFiles())->toBe([]);
    });
});

it('allows the owner to edit official profiles and content while protecting superadmin routes', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $manager = User::factory()->create(['role' => 'management']);
    $profile = PlayerProfile::create(['official_staff_key' => 'ravenix', 'ign' => 'Ravenix`LX', 'pathway' => 'casual']);
    $payload = ['ign' => $profile->ign, 'status' => 'active', 'pathway' => 'casual', 'title' => 'Social Media',
        'staff_division' => 'DIV SOCMED', 'staff_display_order' => 20, 'publish_consent' => true];

    $this->actingAs($manager)->patch('/management/players/'.$profile->id, $payload)->assertForbidden();
    $this->delete('/management/players/'.$profile->id)->assertForbidden();
    $this->get('/superadmin/content')->assertForbidden();
    $this->patch('/superadmin/official-staff/'.$profile->id, $payload)->assertForbidden();

    $this->actingAs($owner)->patch('/superadmin/official-staff/'.$profile->id, $payload)->assertSessionHasNoErrors();
    $this->patch('/superadmin/accounts/'.$owner->id.'/profile', [
        ...$payload, 'ign' => 'iRzell`LX', 'status' => 'inactive', 'staff_display_order' => 70,
    ])->assertSessionHasNoErrors();
    expect($owner->fresh()->is_active)->toBeTrue()->and($owner->playerProfile()->sole()->status)->toBe('active');

    $this->post('/superadmin/content/sponsors', ['name' => 'QA Sponsor', 'is_active' => '1'])->assertSessionHasNoErrors();
    $this->post('/superadmin/content/achievements', ['title' => 'QA Result', 'is_verified' => true])->assertSessionHasErrors('source_url');
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('management.members.0.nick', 'Ravenix`LX')->where('management.members.1.nick', 'iRzell`LX')
        ->where('sponsors.0.name', 'QA Sponsor'));
    $this->get('/roster')->assertInertia(fn (Assert $page) => $page->where('membersByCategory.management.0.ign', 'Ravenix`LX'));
    expect(ActivityLog::whereIn('action', ['profile.update', 'content.save'])->count())->toBe(3);
});

it('links a new or existing management login without replacing an official profile', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $manager = User::factory()->create(['role' => 'management']);
    $existing = User::factory()->create(['role' => 'management']);
    $profile = PlayerProfile::create(['official_staff_key' => 'ravenix', 'ign' => 'Ravenix`LX', 'pathway' => 'casual', 'title' => 'Social Media', 'publish_consent' => true, 'avatar_path' => 'roster-avatars/'.Str::uuid().'.webp']);
    $second = PlayerProfile::create(['official_staff_key' => 'asa', 'ign' => 'Asa`LX', 'pathway' => 'casual', 'status' => 'active']);
    $original = $profile->only('ign', 'pathway', 'title', 'publish_consent', 'avatar_path', 'status');
    $payload = ['name' => 'Ravenix', 'username' => 'ravenix', 'role' => 'management', 'password' => 'Example-Password-2026', 'password_confirmation' => 'Example-Password-2026', 'official_profile_id' => $profile->id];

    $this->actingAs($manager)->post('/management/accounts', $payload)->assertForbidden();
    $this->actingAs($owner)->post('/superadmin/accounts', $payload)->assertSessionHasNoErrors();
    $account = User::where('username', 'ravenix')->sole();
    expect($profile->fresh()->user_id)->toBe($account->id)
        ->and($profile->fresh()->only(array_keys($original)))->toBe($original);
    $this->patch('/superadmin/accounts/'.$existing->id, ['official_profile_id' => $second->id])->assertSessionHasNoErrors();
    expect($second->fresh()->user_id)->toBe($existing->id);
    $this->patch('/superadmin/accounts/'.$account->id, ['role' => 'user'])->assertUnprocessable();
    $this->post('/superadmin/accounts', [...$payload, 'username' => 'duplicate'])->assertUnprocessable();
    $this->assertDatabaseMissing('users', ['username' => 'duplicate']);
    $this->assertDatabaseCount('player_profiles', 2);
    expect(ActivityLog::where('action', 'official.link')->count())->toBe(2);
});

it('delegates staff content but never account control or the owner profile', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $manager = User::factory()->create(['role' => 'management']);
    $peer = User::factory()->create(['role' => 'management']);
    $member = User::factory()->create(['role' => 'user']);
    $ownerProfile = $owner->playerProfile()->create(['ign' => 'iRzell`LX', 'pathway' => 'casual', 'official_staff_key' => 'irzell']);
    $profile = $peer->playerProfile()->create(['ign' => 'Ravenix`LX', 'pathway' => 'casual', 'official_staff_key' => 'ravenix', 'city' => 'Private city']);
    $unlinked = PlayerProfile::create(['ign' => 'Asa`LX', 'pathway' => 'casual', 'official_staff_key' => 'asa']);
    $ordinary = $member->playerProfile()->create(['ign' => 'Ordinary', 'pathway' => 'casual']);
    $data = ['ign' => $profile->ign, 'title' => 'New title', 'pathway' => 'competitive', 'publish_consent' => false, 'placements' => []];
    $url = '/management/staff/'.$profile->id;

    $this->get('/management/staff')->assertRedirect(route('login'));
    $this->actingAs($member)->patch($url, $data)->assertForbidden();
    $this->actingAs($manager)->get('/management/staff')->assertInertia(fn (Assert $page) => $page
        ->component('admin/StaffProfiles')->has('profiles', 2)->missing('profiles.0.city')->missing('profiles.0.user_id'));
    $this->patch('/management/staff/'.$ownerProfile->id, $data)->assertForbidden();
    $this->patch('/management/staff/'.$ordinary->id, $data)->assertForbidden();
    foreach (['status' => 'inactive', 'role' => 'superadmin', 'user_id' => $manager->id, 'password' => 'not-a-real-password', 'official_staff_key' => 'irzell', 'staff_is_leader' => true, 'staff_display_order' => 99] as $field => $value) {
        $this->patch($url, $data + [$field => $value])->assertForbidden();
    }
    $this->patch($url, $data)->assertSessionHasNoErrors();
    expect($profile->fresh()->title)->toBe('New title')->and($profile->fresh()->pathway)->toBe('competitive')
        ->and($profile->fresh()->city)->toBe('Private city')->and($peer->fresh()->is_active)->toBeTrue();
    $this->patch('/management/staff/'.$unlinked->id, [...$data, 'ign' => $unlinked->ign])->assertSessionHasNoErrors();
    $this->patch($url, [...$data, 'publish_consent' => true])->assertSessionHasErrors('consent_confirmed');
    $this->patch($url, [...$data, 'publish_consent' => true, 'consent_confirmed' => true])->assertSessionHasNoErrors();
    expect($profile->fresh()->publish_consent)->toBeTrue();
    $this->patch($url, $data)->assertSessionHasNoErrors();
    expect($profile->fresh()->publish_consent)->toBeFalse();
    expect(ActivityLog::where('action', 'profile.delegated_update')->where('actor_user_id', $manager->id)->count())->toBe(4);
    $this->withSession(['view_as' => 'user'])->patch($url, $data)->assertForbidden();
    $this->actingAs($owner)->withSession(['view_as' => 'management'])->patch('/management/staff/'.$ownerProfile->id, $data)->assertForbidden();
});

it('recovers only missing original imported avatars without changing profiles or consent', function () {
    $root = sys_get_temp_dir().'/lx-persistent-'.Str::uuid();
    File::ensureDirectoryExists($root, 0700);
    $previous = config('filesystems.disks.local.root');
    config(['filesystems.disks.local.root' => $root]);
    Storage::forgetDisk('local');
    try {
        User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
        withOfficialLxSyntheticPortraits(function (string $directory): void {
            $this->artisan('lx:import-official', ['--portraits' => $directory, '--apply' => true])->assertSuccessful();
            $leader = PlayerProfile::where('official_staff_key', 'ironfist')->sole();
            $leader->update(['publish_consent' => true]);
            $path = $leader->avatar_path;
            $original = $leader->fresh()->getAttributes();
            $disk = Storage::disk('local');
            $bytes = $disk->get($path);
            $disk->delete($path);
            $this->artisan('lx:restore-official-avatars', ['--portraits' => $directory])->assertSuccessful();
            expect($disk->exists($path))->toBeFalse();
            $this->artisan('lx:restore-official-avatars', ['--portraits' => $directory, '--apply' => true])->assertSuccessful();
            expect($disk->get($path))->toBe($bytes)
                ->and($leader->fresh()->getAttributes())->toBe($original);
            $this->get('/'.$path)->assertOk();
            $this->artisan('lx:restore-official-avatars', ['--portraits' => $directory, '--apply' => true])->assertSuccessful();
            expect($disk->allFiles('roster-avatars'))->toHaveCount(11);
            $customPath = 'roster-avatars/'.Str::uuid().'.webp';
            $leader->update(['avatar_path' => $customPath]);
            $this->artisan('lx:restore-official-avatars', ['--portraits' => $directory, '--apply' => true])->assertFailed();
            expect($disk->exists($customPath))->toBeFalse()
                ->and($leader->fresh()->avatar_path)->toBe($customPath);
        });
    } finally {
        config(['filesystems.disks.local.root' => $previous]);
        Storage::forgetDisk('local');
        File::deleteDirectory($root);
    }
});
