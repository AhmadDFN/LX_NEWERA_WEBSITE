<?php

use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['lx.enforce_privileged_authentication' => false]);
    $this->actingAs(User::factory()->create(['role' => 'management']));
});

function rosterTeam(string $slug, string $name): Team
{
    return Division::where('slug', $slug)->sole()->teams()->create(['name' => $name]);
}

function rosterPlayer(string $ign, array $extra = [], array $placements = []): PlayerProfile
{
    $player = PlayerProfile::create(['ign' => $ign] + $extra + ['pathway' => 'competitive']);
    foreach ($placements as [$team, $slot]) {
        $player->placements()->create(['division_id' => $team->division_id, 'team_id' => $team->id, 'slot' => $slot]);
    }

    return $player;
}

function rosterPartial(string $url, string $only): TestResponse
{
    $version = test()->flushHeaders()->get('/management/roster')->inertiaPage()['version'];

    return test()->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version, 'X-Inertia-Partial-Component' => 'admin/Roster', 'X-Inertia-Partial-Data' => $only])->get($url);
}

$names = fn (string $url) => collect(test()->get($url)->assertOk()->inertiaProps('profiles.data'))->pluck('ign')->all();

it('searches the whole roster, not one page', function () use ($names) {
    foreach (range(1, 30) as $n) {
        rosterPlayer(sprintf('Uji %02d', $n));
    }
    rosterPlayer('100%_a');

    expect($this->get('/management/roster')->inertiaProps('profiles.data'))->toHaveCount(24)
        ->and($names('/management/roster?q=uji 30'))->toBe(['Uji 30'])
        ->and($names('/management/roster?q=%25_'))->toBe(['100%_a'])
        ->and($names('/management/roster?q=Uji&page=2'))->toHaveCount(6);
});

it('filters by category, pathway, status and consent', function () use ($names) {
    $warfare = rosterTeam('warfare', 'W');
    $operation = rosterTeam('operation', 'O');
    rosterPlayer('Dua', [], [[$warfare, 'starter'], [$operation, 'substitute']]);
    rosterPlayer('Coba', ['pathway' => 'trial', 'publish_consent' => true]);
    rosterPlayer('Santai', ['pathway' => 'casual']);
    rosterPlayer('Pergi', ['status' => 'inactive']);

    expect($names('/management/roster?category=warfare'))->toBe(['Dua'])
        ->and($names('/management/roster?category=operation'))->toBe(['Dua'])
        ->and($names('/management/roster?category=casual'))->toBe(['Santai'])
        ->and($names('/management/roster?category=unplaced'))->toBe(['Coba'])
        ->and($names('/management/roster?pathway=trial'))->toBe(['Coba'])
        ->and($names('/management/roster?status=inactive'))->toBe(['Pergi'])
        ->and($names('/management/roster?consent=yes'))->toBe(['Coba'])
        ->and($names('/management/roster?category=salah&status=x'))->toBe(['Coba', 'Dua', 'Pergi', 'Santai']);
});

it('counts unplaced players like the Lobby', function () {
    rosterPlayer('A');
    rosterPlayer('B', ['pathway' => 'casual']);
    rosterPlayer('C', ['status' => 'inactive']);
    rosterPlayer('D', ['user_id' => User::factory()->create(['role' => 'management'])->id, 'title' => 'Uji']);

    $counts = $this->get('/management/roster?category=casual')->inertiaProps('counts');
    expect($counts['unplaced'])->toBe(1)->toBe($this->get('/dashboard')->inertiaProps('pendingWork.unplaced'))
        ->and($counts)->toMatchArray(['all' => 4, 'management' => 1, 'casual' => 1])
        ->and($this->get('/management/roster?q=B')->inertiaProps('counts'))->toMatchArray(['all' => 1, 'unplaced' => 0]);
});

it('lists staff without their private fields', function () {
    $staff = rosterPlayer('Pengurus', ['user_id' => User::factory()->create(['role' => 'management'])->id, 'title' => 'Kepala uji', 'city' => 'Kota rahasia', 'primary_role' => 'Medic']);

    $row = $this->get('/management/roster?category=management')->assertDontSee('Kota rahasia')->inertiaProps('profiles.data.0');
    expect($row)->toMatchArray(['ign' => 'Pengurus', 'staff' => true, 'title' => 'Kepala uji', 'uid' => null, 'province' => null, 'city' => null, 'primary_role' => null, 'publish_consent' => null]);
    rosterPartial('/management/roster?player='.$staff->id, 'player')->assertNotFound();
});

it('loads one player only when asked', function () {
    $user = User::factory()->create(['role' => 'user', 'username' => 'akun-uji', 'email' => 'uji@example.test']);
    $player = rosterPlayer('Satu', ['user_id' => $user->id, 'city' => 'Kota']);
    $free = User::factory()->create(['role' => 'user', 'username' => 'akun-bebas']);

    foreach (['', '?tab=teams'] as $query) {
        $this->get('/management/roster'.$query)->assertDontSee('uji@example.test')->assertDontSee('akun-uji')->assertDontSee('akun-bebas')
            ->assertInertia(fn (Assert $page) => $page->missing('player')->missing('accounts')->missing('candidates'));
    }
    rosterPartial('/management/roster?player='.$player->id, 'player,accounts')->assertOk()
        ->assertJsonPath('props.player.user.username', 'akun-uji')->assertJsonPath('props.accounts.0.username', $free->username);
});

it('shows a private avatar as missing', function () {
    $path = 'roster-avatars/'.Str::uuid().'.webp';
    rosterPlayer('Privat', ['avatar_path' => $path]);
    rosterPlayer('Publik', ['avatar_path' => $path, 'publish_consent' => true]);

    $rows = $this->get('/management/roster')->inertiaProps('profiles.data');
    expect($rows[0]['avatarUrl'])->toBeNull()->and($rows[1]['avatarUrl'])->toContain('/roster-avatars/');
});

it('shows the whole lineup including staff', function () {
    $team = rosterTeam('detonation', 'D');
    rosterPlayer('Inti', [], [[$team, 'starter']]);
    rosterPlayer('Cadangan', [], [[$team, 'substitute']]);
    rosterPlayer('Pengurus', ['user_id' => User::factory()->create(['role' => 'management'])->id], [[$team, 'starter']]);
    rosterPlayer('Menunggu');

    $props = $this->get('/management/roster?tab=teams&team='.$team->id)->assertOk()->inertiaProps();
    $count = collect($props['divisions'])->flatMap(fn ($division) => $division['teams'])->firstWhere('id', $team->id);
    expect($props['lineup'])->toHaveCount($count['starters'] + $count['substitutes'])->toHaveCount(3)
        ->and($props['team'])->toMatchArray(['id' => $team->id, 'name' => 'D'])
        ->and($props['unplaced']['total'])->toBe(1)
        ->and($props['unplaced']['players'][0]['ign'])->toBe('Menunggu');
});

it('offers candidates without a team in that division', function () {
    $team = rosterTeam('detonation', 'D');
    $other = rosterTeam('operation', 'O');
    rosterPlayer('A santai', ['pathway' => 'casual']);
    rosterPlayer('B operasi', [], [[$other, 'starter']]);
    rosterPlayer('C bebas', ['pathway' => 'trial']);
    rosterPlayer('D sudah', [], [[$team, 'starter']]);
    rosterPlayer('E pergi', ['status' => 'inactive']);
    rosterPlayer('F pengurus', ['user_id' => User::factory()->create(['role' => 'management'])->id]);

    $url = '/management/roster?tab=teams&team='.$team->id;
    expect(array_column(rosterPartial($url, 'candidates')->json('props.candidates'), 'ign'))->toBe(['C bebas', 'B operasi', 'A santai'])
        ->and(array_column(rosterPartial($url.'&candidate=opera', 'candidates')->json('props.candidates'), 'ign'))->toBe(['B operasi']);
});

it('opens the first team when the team is unknown and works without any team', function () {
    Team::query()->delete();
    $this->get('/management/roster?tab=teams')->assertOk()->assertInertia(fn (Assert $page) => $page->where('team', null)->where('lineup', []));
    $team = rosterTeam('warfare', 'Pertama');
    $this->get('/management/roster?tab=teams&team=999')->assertInertia(fn (Assert $page) => $page->where('activeTab', 'teams')->where('team.id', $team->id));
});

it('keeps placements when they are not sent', function () {
    $player = rosterPlayer('Lama', [], [[rosterTeam('warfare', 'Pertama'), 'starter']]);
    $this->patch('/management/roster/'.$player->id, ['ign' => 'Baru', 'pathway' => 'competitive', 'status' => 'active'])->assertSessionHasNoErrors();
    expect($player->fresh()->ign)->toBe('Baru')->and($player->placements()->count())->toBe(1);
});

it('changes only the divisions a panel touched', function () {
    $warfare = rosterTeam('warfare', 'Pertama');
    $operation = rosterTeam('operation', 'Kedua');
    $player = rosterPlayer('Pindah', [], [[$warfare, 'starter'], [$operation, 'starter']]);
    $profile = ['ign' => 'Pindah', 'pathway' => 'competitive', 'status' => 'active'];
    $row = ['division_id' => $warfare->division_id, 'team_id' => $warfare->id, 'slot' => 'substitute'];
    $slots = fn () => $player->placements()->orderBy('division_id')->pluck('slot', 'team_id')->all();

    $this->patch('/management/roster/'.$player->id, $profile + ['placement_divisions' => [$warfare->division_id], 'placements' => [$row]])->assertSessionHasNoErrors();
    expect($slots())->toEqual([$warfare->id => 'substitute', $operation->id => 'starter']);
    $this->patch('/management/roster/'.$player->id, $profile + ['placement_divisions' => [$warfare->division_id], 'placements' => []])->assertSessionHasNoErrors();
    expect($slots())->toEqual([$operation->id => 'starter']);
    $this->patch('/management/roster/'.$player->id, $profile + ['placement_divisions' => [$operation->division_id], 'placements' => [$row]])->assertSessionHasErrors('placements');
    expect($slots())->toEqual([$operation->id => 'starter']);
});
