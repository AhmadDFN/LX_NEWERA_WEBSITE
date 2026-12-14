<?php

use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\RosterWorkbook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('creates active consented roster rows and keeps staff immutable to management', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $staff = PlayerProfile::create(['user_id' => $manager->id, 'ign' => 'Fixture staff', 'pathway' => 'casual']);
    $this->actingAs($manager)->patch('/management/roster/'.$staff->id, ['status' => 'inactive'])->assertForbidden();
    $this->post('/management/roster', ['ign' => 'Fixture member', 'pathway' => 'casual', 'status' => 'active', 'publish_consent' => true])->assertRedirect();
    $this->get('/roster')->assertInertia(fn (Assert $page) => $page->has('membersByCategory.casual', 1)->has('membersByCategory.all', 1));
});

it('allows only superadmin to govern staff and diagnostics', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $this->actingAs($manager)->get('/superadmin/system')->assertForbidden();
    $this->patch('/superadmin/staff/'.$manager->id, ['pathway' => 'competitive'])->assertForbidden();
    $this->actingAs($owner)->patch('/superadmin/staff/'.$manager->id, ['ign' => 'Xua`LX', 'title' => 'Recruitment'])->assertRedirect();
    expect($manager->playerProfile()->sole()->pathway)->toBe('competitive');
    $this->get('/superadmin/system')->assertInertia(fn (Assert $page) => $page->where('diagnostics.database', true));
});

it('validates recruitment and publishes only an open form with a URL', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->patch('/management/settings', ['recruitment_open' => true])->assertSessionHasErrors('recruitment_url');
    $this->patch('/management/settings', ['recruitment_open' => true, 'recruitment_url' => 'https://example.test/form'])->assertRedirect();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('recruitmentOpen', true));
});

it('previews workbook rows and refuses to commit a batch that exceeds slot capacity', function () {
    $this->seed();
    $admin = User::factory()->create(['role' => 'management']);
    $team = Division::where('slug', 'operation')->firstOrFail()->teams()->create(['name' => 'Fixture team']);
    $header = RosterWorkbook::HEADERS;
    $rows = [];
    foreach (range(1, 3) as $i) {
        $row = array_fill_keys($header, '');
        $row = array_replace($row, ['ign' => 'Fixture '.$i, 'pathway' => 'competitive', 'status' => 'active', 'operation_team' => $team->name, 'operation_slot' => 'starter']);
        $rows[] = array_values($row);
    }
    $bytes = RosterWorkbook::write([$header, ...$rows]);
    $file = fn () => UploadedFile::fake()->createWithContent('roster.xlsx', $bytes);
    $this->actingAs($admin)->post('/management/roster/import', ['workbook' => $file()])->assertRedirect();
    $this->assertDatabaseCount('player_profiles', 0);
    $existing = PlayerProfile::create(['ign' => 'Fixture existing', 'pathway' => 'competitive']);
    $existing->placements()->create(['division_id' => $team->division_id, 'team_id' => $team->id, 'slot' => 'starter']);
    $this->post('/management/roster/import', ['workbook' => $file(), 'commit' => true])->assertSessionHasErrors('rows.4.placements.0.slot');
    $this->assertDatabaseCount('player_profiles', 1);
    $this->assertDatabaseCount('division_placements', 1);
    $this->post('/management/roster/import', ['workbook' => $file()])->assertSessionHasErrors('rows.4.placements.0.slot');
    $this->assertDatabaseCount('activity_logs', 0);
});

it('creates a member account and private profile atomically from players', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $url = '/management/players';
    $payload = ['ign' => 'Fixture linked', 'pathway' => 'trial', 'status' => 'inactive', 'province' => 'Test province', 'city' => 'Test city', 'is_ladies' => true, 'account_uid' => '000123', 'username' => 'fixture-linked', 'name' => 'Fixture Linked', 'password' => 'Fixture-pass-123!', 'password_confirmation' => 'Fixture-pass-123!'];
    $this->actingAs($manager)->post($url, $payload)->assertRedirect();
    $user = User::where('username', 'fixture-linked')->sole();
    expect($user->is_active)->toBeFalse();
    $profile = $user->playerProfile()->sole();
    expect($profile->province)->toBe('Test province')->and($profile->is_ladies)->toBeTrue()->and($profile->gameAccounts()->sole()->account_uid)->toBe('000123');
    $this->patch($url.'/'.$profile->id, ['ign' => $profile->ign, 'pathway' => 'trial', 'status' => 'active', 'username' => 'fixture-renamed'])->assertRedirect();
    expect($user->fresh()->is_active)->toBeTrue()->and($user->fresh()->username)->toBe('fixture-renamed');
    $this->delete($url.'/'.$profile->id)->assertRedirect();
    $this->assertModelMissing($profile);
    $this->assertModelMissing($user);
});

it('edits staff profiles at the superadmin accounts boundary', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $url = '/superadmin/accounts/'.$manager->id.'/profile';
    $data = ['ign' => 'Tuff`LX', 'title' => 'Public Relation', 'status' => 'inactive', 'primary_role' => 'Recon'];
    $this->actingAs($manager)->patch($url, $data)->assertForbidden();
    $this->actingAs($owner)->patch($url, $data)->assertRedirect();
    expect($manager->fresh()->is_active)->toBeFalse()->and($manager->playerProfile()->sole()->pathway)->toBe('competitive');
});

it('renames teams and refuses deletion when a teammate is placed', function () {
    $this->seed();
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'detonation')->sole();
    $this->actingAs($manager)->post('/management/teams', ['division_id' => $division->id, 'name' => 'Fixture Team'])->assertRedirect();
    $team = $division->teams()->sole();
    $this->patch('/management/teams/'.$team->id, ['name' => 'Fixture Renamed'])->assertRedirect();
    expect($team->fresh()->name)->toBe('Fixture Renamed');
    $profile = PlayerProfile::create(['ign' => 'Fixture member', 'pathway' => 'competitive']);
    $profile->placements()->create(['division_id' => $division->id, 'team_id' => $team->id, 'slot' => 'starter']);
    $this->delete('/management/teams/'.$team->id)->assertSessionHasErrors('team');
    $profile->placements()->delete();
    $this->delete('/management/teams/'.$team->id)->assertRedirect();
    $this->assertModelMissing($team);
});

it('shows staff on the landing only with active status and consent', function () {
    $staff = User::factory()->create(['role' => 'management']);
    $profile = $staff->playerProfile()->create(['ign' => 'Fixture staff', 'title' => 'Fixture title', 'pathway' => 'casual', 'province' => 'Private province']);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('management.leader', null)->has('management.members', 0));
    $profile->update(['publish_consent' => true]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('management.members.0.nick', 'Fixture staff')->missing('management.members.0.province'));
    $this->get('/roster')->assertInertia(fn (Assert $page) => $page->where('membersByCategory.management.0.title', 'Fixture title')->has('membersByCategory.all', 1)->missing('membersByCategory.all.0.title')->missing('membersByCategory.casual.0.pathway'));
});

it('converts avatars to private WebP and serves only active consented media', function () {
    Storage::fake('local');
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/players', ['ign' => 'Fixture Photo', 'pathway' => 'casual', 'status' => 'active', 'secondary_roles' => '["Medic"]', 'placements' => '[]', 'avatar' => UploadedFile::fake()->image('photo.png', 48, 60)])->assertRedirect();
    $profile = PlayerProfile::where('ign', 'Fixture Photo')->sole();
    expect($profile->secondary_roles)->toBe(['Medic']);
    Storage::disk('local')->assertExists($profile->avatar_path);
    expect(getimagesizefromstring(Storage::disk('local')->get($profile->avatar_path))[2])->toBe(IMAGETYPE_WEBP);
    $this->get('/'.$profile->avatar_path)->assertNotFound();
    $profile->update(['publish_consent' => true]);
    $this->get('/'.$profile->avatar_path)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $profile->update(['status' => 'inactive']);
    $this->get('/'.$profile->avatar_path)->assertNotFound();
});

it('imports only a validated workbook, attributes the audit and denies staff targets', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $header = RosterWorkbook::HEADERS;
    $row = fn (array $values) => array_values(array_replace(array_fill_keys($header, ''), $values));
    $make = fn (...$rows) => UploadedFile::fake()->createWithContent('roster.xlsx', RosterWorkbook::write([$header, ...$rows]));
    $url = '/management/roster/import';
    $this->actingAs($manager)->get($url)->assertInertia(fn (Assert $page) => $page->component('admin/Import'));
    $this->get($url.'/template')->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="lx-roster-template.xlsx"');
    $this->post($url, ['workbook' => $make($row(['ign' => 'Staff', 'pathway' => 'casual', 'status' => 'active', 'username' => $manager->username]))])->assertForbidden();
    $this->post($url, ['workbook' => $make($row(['ign' => 'Fixture', 'pathway' => 'unknown']), $row(['ign' => 'Fixture', 'pathway' => 'casual', 'status' => 'active']))])
        ->assertSessionHasErrors(['rows.2.pathway', 'rows.2.status', 'rows.3.ign']);
    $data = $row(['ign' => 'Fixture imported', 'pathway' => 'casual', 'status' => 'active', 'account_uid' => '0000123', 'publish_consent' => '1']);
    $bytes = RosterWorkbook::write([$header, $data]);
    $file = fn () => UploadedFile::fake()->createWithContent('roster.xlsx', $bytes);
    $this->post($url, ['workbook' => $file(), 'commit' => true])->assertSessionHasErrors('workbook');
    $this->from($url)->post($url, ['workbook' => $file()])->assertRedirect($url);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('preview.0.ign', 'Fixture imported')->where('preview.0.consent', true)->where('preview.0.teams', [])->missing('preview.0.account_uid'));
    $different = $make($row(['ign' => 'Different fixture', 'pathway' => 'casual', 'status' => 'active']));
    $this->post($url, ['workbook' => $different, 'commit' => true])
        ->assertSessionHasErrors(['workbook' => 'Preview ulang file yang sama sebelum menyimpan.']);
    $this->assertDatabaseCount('player_profiles', 0);
    $this->post($url, ['workbook' => $file(), 'commit' => true])->assertRedirect('/management/players');
    expect(PlayerProfile::sole()->gameAccounts()->sole()->account_uid)->toBe('0000123');
    $this->assertDatabaseHas('activity_logs', ['actor_user_id' => $manager->id, 'module' => 'roster', 'action' => 'import.create']);
});

it('deduplicates a player across public division tabs without disclosing profile fields', function () {
    $this->seed();
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $placements = Division::whereIn('slug', ['warfare', 'operation'])->get()->map(fn ($division) => ['division_id' => $division->id, 'team_id' => $division->teams()->create(['name' => 'Fixture team'])->id, 'slot' => 'starter'])->all();
    $staff = $manager->playerProfile()->create(['ign' => 'IronFist`LX', 'title' => 'Leader', 'status' => 'active', 'pathway' => 'competitive', 'publish_consent' => true]);
    $this->actingAs($manager)->patch('/management/players/'.$staff->id, ['placements' => $placements])->assertForbidden();
    $this->actingAs($owner)->patch('/superadmin/accounts/'.$manager->id.'/profile', ['ign' => $staff->ign, 'pathway' => 'competitive', 'status' => 'active', 'placements' => $placements, 'province' => 'Private', 'account_uid' => '777'])->assertSessionHasNoErrors();
    $this->get('/roster')->assertInertia(fn (Assert $page) => $page->has('membersByCategory.warfare', 1)->has('membersByCategory.operation', 1)->has('membersByCategory.all', 1)
        ->where('membersByCategory.management.0.title', 'Leader')->missing('membersByCategory.warfare.0.title')->missing('membersByCategory.operation.0.account_uid')->missing('membersByCategory.management.0.province'));
});

it('enforces feature flags only changed by superadmin', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $this->actingAs($manager)->patch('/superadmin/system/roster_import', ['enabled' => false])->assertForbidden();
    $this->actingAs($owner)->patch('/superadmin/system/roster_import', ['enabled' => false])->assertRedirect();
    $this->actingAs($manager)->post('/management/roster/import')->assertForbidden();
    $this->get('/management/roster/import')->assertInertia(fn (Assert $page) => $page->where('enabled', false));
});

it('links an unassigned user to an existing roster profile but cannot replace the link', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $member = User::factory()->create();
    $replacement = User::factory()->create();
    $profile = PlayerProfile::create(['ign' => 'Fixture orphan', 'pathway' => 'casual', 'status' => 'inactive']);
    $url = '/management/players/'.$profile->id;
    $data = ['ign' => $profile->ign, 'pathway' => 'casual', 'status' => 'inactive'];
    $this->actingAs($manager)->patch($url, $data + ['user_id' => $member->id])->assertSessionHasNoErrors();
    expect($profile->fresh()->user_id)->toBe($member->id)->and($member->fresh()->is_active)->toBeFalse();
    $this->patch($url, $data + ['user_id' => $replacement->id])->assertSessionHasErrors('user_id');
    $this->patch($url, $data + ['user_id' => $manager->id])->assertForbidden();
});

it('rejects an import when a resolved user id changes after preview', function () {
    $this->seed();
    $manager = User::factory()->create(['role' => 'management']);
    $target = User::factory()->create(['username' => 'fixture-target']);
    $header = RosterWorkbook::HEADERS;
    $row = array_values(array_replace(array_fill_keys($header, ''), ['ign' => 'Snapshot fixture', 'pathway' => 'casual', 'status' => 'active', 'username' => 'fixture-target']));
    $bytes = RosterWorkbook::write([$header, $row]);
    $file = fn () => UploadedFile::fake()->createWithContent('roster.xlsx', $bytes);
    $url = '/management/roster/import';
    $this->actingAs($manager)->from($url)->post($url, ['workbook' => $file()])->assertRedirect($url);
    $target->delete();
    User::factory()->create(['username' => 'fixture-target']);
    $this->post($url, ['workbook' => $file(), 'commit' => true])->assertSessionHasErrors(['workbook' => 'Akun atau tim tujuan berubah sejak pratinjau. Lakukan pratinjau ulang.']);
    $this->assertDatabaseCount('player_profiles', 0);
    $this->assertDatabaseCount('activity_logs', 0);
    $this->assertArrayNotHasKey('roster_import_targets', session()->all());
});

it('rejects an import when a resolved team id changes after preview', function () {
    $this->seed();
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'operation')->sole();
    $team = $division->teams()->create(['name' => 'Snapshot Team']);
    $header = RosterWorkbook::HEADERS;
    $row = array_values(array_replace(array_fill_keys($header, ''), ['ign' => 'Snapshot team fixture', 'pathway' => 'casual', 'status' => 'active', 'operation_team' => 'Snapshot Team', 'operation_slot' => 'starter']));
    $bytes = RosterWorkbook::write([$header, $row]);
    $file = fn () => UploadedFile::fake()->createWithContent('roster.xlsx', $bytes);
    $url = '/management/roster/import';
    $this->actingAs($manager)->from($url)->post($url, ['workbook' => $file()])->assertRedirect($url);
    $team->delete();
    $division->teams()->create(['name' => 'Snapshot Team']);
    $this->post($url, ['workbook' => $file(), 'commit' => true])->assertSessionHasErrors(['workbook' => 'Akun atau tim tujuan berubah sejak pratinjau. Lakukan pratinjau ulang.']);
    $this->assertDatabaseCount('player_profiles', 0);
    $this->assertDatabaseCount('division_placements', 0);
    $this->assertDatabaseCount('activity_logs', 0);
});

it('downloads a styled roster with validated choices and a blank import sheet', function () {
    $file = UploadedFile::fake()->createWithContent('template.xlsx', RosterWorkbook::write([RosterWorkbook::HEADERS]));
    $zip = new ZipArchive;
    $zip->open($file->getRealPath());
    $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
    expect($zip->getFromName('xl/styles.xml'))->toContain('numFmtId="49"');
    expect($xml)->toContain('state="frozen"', 'B2:B501', 'Q2:Q501', 'competitive,trial,casual');
    $zip->close();
    expect(RosterWorkbook::read($file->getRealPath()))->toBe([]);
});
