<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Services\RosterData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

it('uses official team limits for roster edits and imports', function (string $slug, int $starters, int $subs) {
    expect(RosterData::capacity($slug, 'starter'))->toBe($starters)
        ->and(RosterData::capacity($slug, 'substitute'))->toBe($subs);
})->with([['warfare', 20, 5], ['detonation', 5, 2], ['operation', 3, 2]]);

it('publishes only consented team totals and warfare codes', function (string $role) {
    config(['lx.enforce_privileged_authentication' => false]);
    if ($role !== 'guest') {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }
    if ($role === 'management') {
        $this->withSession(['view_as' => 'user']);
    }
    $teams = [];
    foreach (['warfare', 'operation'] as $slug) {
        $division = DB::table('divisions')->where('slug', $slug)->value('id');
        $teams[$slug] = DB::table('teams')->insertGetId(['division_id' => $division, 'name' => 'Test '.$slug]);
        foreach ([['active', true, 'starter', 'A'], ['active', true, 'substitute', 'A'], ['inactive', true, 'starter', 'hidden'], ['active', false, 'substitute', 'hidden']] as $i => [$status, $consent, $slot, $code]) {
            $id = DB::table('player_profiles')->insertGetId(['ign' => $slug.$i, 'status' => $status, 'publish_consent' => $consent, 'pathway' => 'competitive', 'province' => 'hidden']);
            DB::table('division_placements')->insert(['player_profile_id' => $id, 'division_id' => $division, 'team_id' => $teams[$slug], 'slot' => $slot, 'squad_code' => $code]);
        }
    }
    DB::table('site_settings')->insert(['recruitment_open' => false, 'recruitment_url' => 'https://example.org/hidden']);
    foreach (['/roster', '/'] as $path) {
        $props = $this->get($path)->assertOk()->inertiaProps();
        expect(json_encode($props))->not->toMatch('/"(account_uid|province|city|primary_role|secondary_roles|vehicle_specialties|is_ladies|pathway)"|hidden/');

        if ($path === '/') {
            expect($props['recruitmentUrl'])->toBeNull();

            continue;
        }
        foreach ($teams as $slug => $id) {
            expect(collect($props['teamQuotas'])->firstWhere('id', $id))->toEqual(['id' => $id, 'name' => 'Test '.$slug, 'division' => $slug, 'starters' => 1, 'substitutes' => 1, 'squads' => $slug === 'warfare' ? ['A'] : []]);
        }
    }
})->with(['guest', 'user', 'management']);
it('masks the operator during preview', function () {
    config(['lx.enforce_privileged_authentication' => false]);
    $user = User::factory()->create(['role' => 'management', 'name' => 'PrivateOwner']);
    DB::table('player_profiles')->insert(['user_id' => $user->id, 'ign' => 'Owner', 'pathway' => 'trial']);
    $this->actingAs($user)->get('/settings/profile')->assertInertia(fn ($page) => $page->where('rosterProfile.ign', 'Owner'));
    $props = $this->withSession(['view_as' => 'user', 'status' => 'PrivateOwner'])->get('/settings/profile')->assertOk()->inertiaProps();
    expect($props['auth']['user'])->toBe(['id' => 0, 'name' => 'View As'])
        ->and($props['auth']['viewAs'])->toBe('user')
        ->and($props['auth']['effectiveRole'])->toBe('user')
        ->and($props['profile']['role'])->toBe('user')
        ->and($props['profile']['username'])->toBe('')
        ->and($props['profile']['email'])->toBeNull()
        ->and($props['rosterProfile'])->toBeNull()
        ->and($props['avatarUpload'])->toBeFalse()
        ->and(json_encode($props))->not->toContain('PrivateOwner');
});

it('denies the private avatar during preview', function () {
    config(['lx.enforce_privileged_authentication' => false]);
    $user = User::factory()->create(['role' => 'management']);
    $path = 'roster-avatars/'.fake()->uuid().'.webp';
    Storage::fake('local')->put($path, 'owner');
    DB::table('player_profiles')->insert(['user_id' => $user->id, 'ign' => 'Owner', 'pathway' => 'trial', 'avatar_path' => $path]);
    $this->actingAs($user)->get('/settings/profile/avatar')->assertOk();
    $this->withSession(['view_as' => 'user'])->get('/settings/profile/avatar')->assertForbidden();
});

it('filters nested private validation keys on public pages', function () {
    $request = Request::create('/roster');
    $request->setLaravelSession(session()->driver());
    $request->session()->put('errors', (new ViewErrorBag)->put('default', new MessageBag([
        'profiles.0.city' => ['hidden'],
        'profiles[0][province]' => ['hidden'],
        'account_uid' => ['hidden'],
        'primary_role' => ['hidden'],
        'secondary_roles.0' => ['hidden'],
        'vehicle_specialties.0' => ['hidden'],
        'is_ladies' => ['hidden'],
        'pathway' => ['hidden'],
        'other' => ['visible'],
    ])));
    $errors = app(HandleInertiaRequests::class)->resolveValidationErrors($request);
    expect((array) $errors)->toBe(['other' => 'visible']);
});

it('sends members only public roster fields', function () {
    config(['lx.enforce_privileged_authentication' => false]);
    $staff = User::factory()->create(['role' => 'management']);
    DB::table('player_profiles')->insert([
        ['user_id' => $staff->id, 'ign' => 'Pengurus', 'title' => 'Manajer', 'status' => 'active', 'publish_consent' => true, 'pathway' => 'casual', 'city' => 'Rahasia'],
        ['user_id' => null, 'ign' => 'Anggota', 'title' => null, 'status' => 'active', 'publish_consent' => true, 'pathway' => 'casual', 'city' => 'Rahasia'],
    ]);
    $categories = $this->actingAs(User::factory()->create(['role' => 'user']))->get('/roster')->assertOk()->inertiaProps('membersByCategory');
    expect($categories['management'])->not->toBeEmpty()->and($categories['casual'])->not->toBeEmpty();
    foreach ($categories as $category => $members) {
        foreach ($members as $member) {
            expect(array_keys($member))->toBe(['id', 'ign', 'avatarUrl', ...($category === 'management' ? ['title'] : [])]);
        }
    }
});
