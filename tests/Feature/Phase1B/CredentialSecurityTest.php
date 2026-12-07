<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\CredentialSecurity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

it('requires the current password for email changes but not name edits', function () {
    $user = User::factory()->create();
    $email = $user->email;
    $this->actingAs($user)->patch('/settings/profile', ['name' => 'Renamed', 'email' => $email])->assertSessionHasNoErrors();
    $this->patch('/settings/profile', ['name' => 'Renamed', 'email' => 'changed@example.test'])->assertSessionHasErrors('current_password');
    $this->patch('/settings/profile', ['name' => 'Renamed', 'email' => null, 'current_password' => 'incorrect'])->assertSessionHasErrors('current_password');
    expect($user->fresh()->email)->toBe($email);

    $token = Password::broker()->createToken($user);
    $this->patch('/settings/profile', ['name' => 'Renamed', 'email' => null, 'current_password' => 'password'])->assertSessionHasNoErrors();
    expect($user->fresh()->email)->toBeNull()
        ->and(Password::broker()->tokenExists($user, $token))->toBeFalse();
    $log = ActivityLog::sole();
    expect($log->action)->toBe('email.change')
        ->and($log->changes['after'])->toBe(['email_changed' => true]);
});

it('binds a real login to its credentials and denies a stale browser session', function () {
    $user = User::factory()->create();
    $oldToken = $user->getRememberToken();
    $this->post('/login', ['login' => $user->username, 'password' => 'password'])
        ->assertSessionHas(CredentialSecurity::SESSION_KEY);
    $oldProof = session()->get(CredentialSecurity::SESSION_KEY);
    $this->get('/dashboard')->assertOk();

    $this->put('/settings/password', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->assertSessionHasNoErrors();
    expect($user->fresh()->getRememberToken())->not->toBe($oldToken);
    $this->get('/dashboard')->assertOk();
    $this->withSession([CredentialSecurity::SESSION_KEY => $oldProof])->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});

it('revokes database sessions and reset tokens for an admin credential change', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $member = User::factory()->create();
    $token = Password::broker()->createToken($member);
    $oldRemember = $member->getRememberToken();
    $oldProof = CredentialSecurity::fingerprint($member);
    config(['session.driver' => 'database']);
    foreach (['fixture-one', 'fixture-two'] as $id) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $member->id, 'payload' => '', 'last_activity' => time()]);
    }

    $this->actingAs($manager)->patch('/management/accounts/'.$member->id, ['password' => 'new-password', 'password_confirmation' => 'new-password'])->assertSessionHasNoErrors();
    expect(DB::table('sessions')->where('user_id', $member->id)->count())->toBe(0)
        ->and($member->fresh()->getRememberToken())->not->toBe($oldRemember)
        ->and(Password::broker()->tokenExists($member, $token))->toBeFalse()
        ->and(CredentialSecurity::matches($member->fresh(), $oldProof))->toBeFalse();
});

it('rejects a pending factor challenge after a password change', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post('/login', ['login' => $user->username, 'password' => 'password'])->assertSessionHas(CredentialSecurity::CHALLENGE_KEY);
    $user->forceFill(['password' => 'new-password'])->save();
    $this->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-1'])->assertRedirect('/login');
    $this->assertGuest();
});

it('does not allow a reset token for an unverified recovery email', function () {
    $user = User::factory()->unverified()->create();
    $token = Password::broker()->createToken($user);
    $this->post(route('password.update'), ['email' => $user->email, 'token' => $token, 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertSessionHasErrors('email');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseEmpty('activity_logs');
});

it('records token-authorized password resets without secrets', function () {
    $user = User::factory()->create();
    $token = Password::broker()->createToken($user);
    $oldProof = CredentialSecurity::fingerprint($user);
    $this->post(route('password.update'), ['email' => $user->email, 'token' => $token, 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect('/login');
    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue()
        ->and(CredentialSecurity::matches($user->fresh(), $oldProof))->toBeFalse()
        ->and(Password::broker()->tokenExists($user, $token))->toBeFalse();
    $log = ActivityLog::sole();
    expect($log->action)->toBe('password.reset')
        ->and($log->actor_user_id)->toBe($user->id)
        ->and($log->changes['after'])->toBe(['authorization' => 'password_reset_token']);
});
