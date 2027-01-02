<?php

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('seeds only the official modes and closed recruitment', function () {
    $this->seed()->seed();
    expect(DB::table('divisions')->pluck('slug')->sort()->values()->all())->toBe(['detonation', 'operation', 'warfare']);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseHas('site_settings', ['id' => 1, 'recruitment_open' => false]);
});

it('authenticates by username or email', function (bool $email) {
    $user = User::factory()->create(['username' => 'operator']);
    $this->post('/login', ['login' => $email ? $user->email : 'OPERATOR', 'password' => 'password'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
})->with([false, true]);

it('synchronizes activity and revokes access on the next request', function () {
    $user = User::factory()->create();
    $profile = PlayerProfile::create(['user_id' => $user->id, 'ign' => 'operator', 'pathway' => 'trial']);
    $this->actingAs($user);
    $profile->update(['status' => 'inactive']);
    expect($user->fresh()->is_active)->toBeFalse();
    $this->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
    $this->post('/login', ['login' => $user->username, 'password' => 'password'])->assertSessionHasErrors('login');
});

it('enforces admin route and target boundaries', function () {
    $member = User::factory()->create();
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $this->actingAs($member)->get('/management')->assertForbidden();
    $this->get('/superadmin')->assertForbidden();
    $this->actingAs($manager)->get('/superadmin')->assertForbidden();
    $this->post('/management/accounts', ['role' => 'management'])->assertForbidden();
    $this->patch('/management/accounts/'.$manager->id, ['is_active' => false])->assertForbidden();
    $this->patch('/management/accounts/'.$owner->id, ['is_active' => false])->assertForbidden();
    $this->patch('/management/accounts/'.$member->id, ['is_active' => false])->assertRedirect();
    $this->assertDatabaseHas('activity_logs', ['actor_user_id' => $manager->id, 'actor_role' => 'management', 'subject_id' => $member->id]);
});

it('filters staff accounts before pagination without broadening management access', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $manager = User::factory()->create(['role' => 'management', 'username' => 'zz-manager']);
    User::factory()->count(25)->sequence(fn ($sequence) => ['username' => 'member-'.$sequence->index])->create();

    $this->actingAs($owner)->get('/superadmin/accounts?role=management')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('accountRole', 'management')
            ->where('accounts.total', 1)
            ->where('accounts.data.0.id', $manager->id));

    $this->actingAs($manager)->get('/management/accounts?role=management')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('accountRole', null)
            ->where('accounts.total', 25)
            ->where('accounts.data.0.role', 'user'));
});

it('allows downward preview without changing the logged in actor', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $this->actingAs($owner)->post('/view-as', ['role' => 'management'])->assertRedirect('/dashboard');
    $this->get('/superadmin')->assertForbidden();
    $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('auth.viewAs', 'management'));
    $this->assertAuthenticatedAs($owner);
    $this->delete('/view-as')->assertRedirect('/dashboard');
    $this->assertDatabaseHas('activity_logs', ['actor_user_id' => $owner->id, 'actor_role' => 'superadmin', 'action' => 'view_as.exit']);
});

it('isolates audit views and retains deleted actor snapshots', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $manager = User::factory()->create(['role' => 'management']);
    $other = User::factory()->create(['role' => 'management']);
    $this->actingAs($owner)->post('/view-as', ['role' => 'user']);
    $this->delete('/view-as');
    $private = DB::table('activity_logs')->where('actor_user_id', $owner->id)->value('id');
    $this->actingAs($other)->post('/view-as', ['role' => 'user']);
    $this->delete('/view-as');
    $otherId = $other->id;
    $other->delete();
    $this->actingAs($manager)->get('/management/logs')->assertInertia(fn (Assert $page) => $page->has('logs.data', 2));
    $this->get('/management/logs/'.$private)->assertNotFound();
    $this->actingAs($owner)->get('/superadmin/logs?tab=superadmin')->assertInertia(fn (Assert $page) => $page->has('logs.data', 2));
    $this->get('/superadmin/logs?tab=management&actor='.$otherId)->assertInertia(fn (Assert $page) => $page
        ->has('logs.data', 2)->where('logs.data.0.actor_snapshot.id', $otherId)
        ->where('logs.data.0.actor_user_id', null)->where('logs.data.0.changes.before.role', 'user'));
});

it('rejects inactive users who are already at the two-factor challenge', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post('/login', ['login' => $user->username, 'password' => 'password'])->assertSessionHas('login.id', $user->id);
    $user->forceFill(['is_active' => false])->save();
    $this->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-1'])->assertSessionMissing('login.id');
    $this->assertGuest();
});

it('enforces placement uniqueness per mode without blocking cross-mode players', function () {
    $this->seed();
    $profile = PlayerProfile::create(['ign' => 'CrossMode', 'pathway' => 'competitive']);
    $modes = Division::whereIn('slug', ['warfare', 'operation'])->get()->keyBy('slug');
    $warfare = $modes['warfare']->teams()->create(['name' => 'Test A']);
    $operations = $modes['operation']->teams()->create(['name' => 'Test B']);
    $profile->placements()->create(['team_id' => $warfare->id, 'division_id' => $warfare->division_id, 'slot' => 'starter', 'squad_code' => 'A']);
    expect(fn () => $profile->placements()->create(['team_id' => $operations->id, 'division_id' => $operations->division_id, 'slot' => 'substitute', 'squad_code' => 'B']))->toThrow(DomainException::class);
    $profile->placements()->create(['team_id' => $operations->id, 'division_id' => $operations->division_id, 'slot' => 'substitute']);
    expect($profile->placements()->count())->toBe(2);
    expect(fn () => $profile->placements()->create(['team_id' => $warfare->id, 'division_id' => $warfare->division_id, 'slot' => 'starter']))->toThrow(QueryException::class);
});

it('keeps pathway separate from public roster placement and organization title', function () {
    $this->seed();
    $staff = User::factory()->create(['role' => 'management']);
    PlayerProfile::create(['user_id' => $staff->id, 'ign' => 'Staff', 'title' => 'Staff Title', 'pathway' => 'casual', 'publish_consent' => true]);
    PlayerProfile::create(['ign' => 'Trial', 'pathway' => 'trial', 'publish_consent' => true]);
    $this->get('/roster')->assertInertia(fn (Assert $page) => $page
        ->has('membersByCategory.casual', 1)->where('membersByCategory.casual.0.ign', 'Staff')
        ->missing('membersByCategory.casual.0.pathway')->missing('membersByCategory.casual.0.title')
        ->where('membersByCategory.management.0.title', 'Staff Title')->has('membersByCategory.all', 2));
});

it('reserves superadmin identity and prohibits upward previews', function () {
    expect(fn () => User::factory()->create(['role' => 'superadmin']))->toThrow(DomainException::class);
    expect(fn () => User::factory()->create(['username' => 'IRZELL']))->toThrow(DomainException::class);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/view-as', ['role' => 'superadmin'])->assertForbidden();
    $this->post('/view-as', ['role' => 'user'])->assertRedirect('/dashboard');
    $this->get('/management/accounts')->assertForbidden();
});

it('allows a member without email to save their name', function () {
    $user = User::factory()->create(['email' => null]);
    $this->actingAs($user)->patch('/settings/profile', ['name' => 'Updated member', 'email' => null])->assertRedirect('/settings/profile');
    expect($user->fresh()->name)->toBe('Updated member');
});

it('keeps credential changes out of append-only audit snapshots', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/accounts', [
        'name' => 'New account fixture', 'username' => 'new-member',
        'password' => 'Test-only-passphrase', 'password_confirmation' => 'Test-only-passphrase',
    ])->assertRedirect();
    $log = ActivityLog::sole();
    expect($log->changes['after']['username'])->toBe('new-member');
    expect($log->changes['after'])->not->toHaveKey('password');
    expect(fn () => $log->update(['summary' => 'changed']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});

it('rolls back a log together with the operation it records', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $request = Request::create('/management/accounts', 'POST');
    $request->setUserResolver(fn () => $manager);
    expect(fn () => DB::transaction(function () use ($request) {
        ActivityLogger::record($request, 'accounts', 'create', 'Rolled back', 'user', 1, [], []);
        throw new RuntimeException('rollback');
    }))->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('activity_logs', 0);
});
