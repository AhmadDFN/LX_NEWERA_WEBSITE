<?php

use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Models\ActivityLog;
use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

it('deactivates a linked roster profile and retains the original actor when a member self deletes', function () {
    $member = User::factory()->create();
    $profile = PlayerProfile::create([
        'user_id' => $member->id, 'ign' => 'Deletion fixture', 'pathway' => 'casual',
        'status' => 'active', 'publish_consent' => true,
    ]);

    $this->actingAs($member)->delete('/settings/profile', ['password' => 'password'])->assertRedirect('/');
    $this->assertGuest();
    $this->assertModelMissing($member);
    expect($profile->fresh()->status)->toBe('inactive')->and($profile->fresh()->user_id)->toBeNull();
    $log = ActivityLog::sole();
    expect($log->actor_user_id)->toBeNull()
        ->and($log->actor_snapshot['id'])->toBe($member->id)
        ->and($log->action)->toBe('self_delete');
    $this->get('/roster')->assertInertia(fn (Assert $page) => $page->has('membersByCategory.all', 0));
});

it('denies privileged self deletion even during role preview', function (string $role, string $username) {
    $user = User::factory()->create(compact('role', 'username'));
    $this->actingAs($user)->withSession(['view_as' => 'user'])
        ->delete('/settings/profile', ['password' => 'password'])->assertForbidden();
    $this->assertModelExists($user);
})->with([['management', 'manager'], ['superadmin', 'iRzell']]);

it('shares only public-safe identity on Inertia responses and keeps nullable email in settings', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('auth.user', null));
    $user = User::factory()->create(['email' => null, 'email_verified_at' => null]);
    $this->actingAs($user)->get('/roster')->assertInertia(fn (Assert $page) => $page
        ->has('auth', 3)->has('auth.user', 2)
        ->where('auth.user.id', $user->id)->where('auth.user.name', $user->name));
    $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->where('profile.email', null)->where('mustVerifyEmail', false));
});

it('blocks privileged areas until the session completes a Fortify challenge and any supplied email is verified', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    $recoveryCode = Str::random(32);
    $manager = User::factory()->withTwoFactor()->unverified()->create([
        'role' => 'management', 'two_factor_recovery_codes' => encrypt(json_encode([$recoveryCode])),
    ]);
    $this->post('/login', ['login' => $manager->username, 'password' => 'password'])
        ->assertRedirect('/two-factor-challenge');
    $this->post('/two-factor-challenge', ['recovery_code' => $recoveryCode])
        ->assertSessionHas(EnsurePrivilegedAuthentication::SESSION_KEY);
    $this->get('/dashboard')->assertOk();
    $this->get('/management')->assertForbidden();

    $manager->forceFill(['email_verified_at' => now()])->save();
    $this->actingAs($manager->fresh())->get('/management')->assertRedirect('/dashboard');
    $this->withSession([EnsurePrivilegedAuthentication::SESSION_KEY => 'stale'])
        ->get('/management')->assertForbidden();
    $this->post('/view-as', ['role' => 'user'])->assertForbidden();
});

it('allows the username-only owner to enter after a confirmed factor challenge', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    $recoveryCode = Str::random(32);
    $owner = User::factory()->withTwoFactor()->create([
        'role' => 'superadmin', 'username' => 'iRzell', 'email' => null, 'email_verified_at' => null,
        'two_factor_recovery_codes' => encrypt(json_encode([$recoveryCode])),
    ]);
    $this->post('/login', ['login' => $owner->username, 'password' => 'password']);
    $this->post('/two-factor-challenge', ['recovery_code' => $recoveryCode]);
    $this->get('/superadmin')->assertRedirect('/dashboard');
});

it('rejects legacy portrait URLs and only projects consent-gated avatar URLs', function () {
    $this->get('/images/Pengurus/Asa.webp')->assertNotFound();
    $this->get('/images/irzell.jpeg')->assertNotFound();
    expect(public_path('images/Pengurus/Asa.webp'))->not->toBeFile()
        ->and(public_path('images/irzell.jpeg'))->not->toBeFile();
});

it('preserves exact UID strings and allows the same UID in a different game', function () {
    $profile = PlayerProfile::create(['ign' => 'UID fixture', 'pathway' => 'casual']);
    $profile->gameAccounts()->create(['game_slug' => 'delta-force', 'account_uid' => '000123']);
    $profile->gameAccounts()->create(['game_slug' => 'other-game', 'account_uid' => '000123']);

    expect(DB::table('player_game_accounts')->where('account_uid', '000123')->count())->toBe(2);
});

it('rolls back self deletion when the audit entry cannot be recorded', function () {
    $member = User::factory()->create();
    $profile = PlayerProfile::create([
        'user_id' => $member->id, 'ign' => 'Rollback fixture', 'pathway' => 'casual',
        'status' => 'active', 'publish_consent' => true,
    ]);
    ActivityLog::creating(static fn () => throw new RuntimeException('Fixture audit failure'));

    $this->actingAs($member)->delete('/settings/profile', ['password' => 'password'])->assertServerError();
    $this->assertAuthenticatedAs($member);
    expect($profile->fresh()->status)->toBe('active')
        ->and($profile->fresh()->user_id)->toBe($member->id)
        ->and($member->fresh()->is_active)->toBeTrue();
    $this->assertDatabaseEmpty('activity_logs');
});
