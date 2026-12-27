<?php

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['lx.enforce_privileged_authentication' => false]);
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $team = fn (string $slug, string $name) => Division::where('slug', $slug)->sole()->teams()->create(['name' => $name]);
    $this->warfare = $team('warfare', 'W');
    $this->operation = $team('operation', 'O');
    $this->other = $team('operation', 'O2');
    $this->place = fn (PlayerProfile $player, $team, string $slot = 'starter') => $player->placements()->create(['division_id' => $team->division_id, 'team_id' => $team->id, 'slot' => $slot]);
    $this->player = fn (string $ign, array $extra = []) => PlayerProfile::create(['ign' => $ign] + $extra + ['pathway' => 'competitive']);
    $this->fill = fn ($team, PlayerProfile $player, array $extra = []) => $this->from('/management/roster?tab=teams')
        ->post("/management/teams/{$team->id}/players", $extra + ['player_id' => $player->id, 'slot' => 'starter']);
});

it('keeps other divisions when filling a slot', function () {
    $player = ($this->player)('Satu');
    $before = ($this->place)($player, $this->operation, 'substitute')->fresh()->toArray();

    ($this->fill)($this->warfare, $player, ['squad_code' => 'ALPHA'])->assertRedirect('/management/roster?tab=teams')->assertSessionHasNoErrors();

    expect($player->placements()->count())->toBe(2)
        ->and(collect($player->placements()->where('division_id', $this->operation->division_id)->sole()->toArray())->except('updated_at')->all())->toBe(collect($before)->except('updated_at')->all());
    $this->assertDatabaseHas('division_placements', ['player_profile_id' => $player->id, 'team_id' => $this->warfare->id, 'slot' => 'starter', 'squad_code' => 'ALPHA']);
});

it('refuses a full slot and an over capacity team', function () {
    foreach (['A', 'B', 'C'] as $ign) {
        ($this->place)(($this->player)($ign), $this->operation);
    }
    $late = ($this->player)('Telat');
    ($this->fill)($this->operation, $late)->assertSessionHasErrors('slot');
    ($this->fill)($this->operation, $late, ['slot' => 'substitute'])->assertSessionHasNoErrors();

    ($this->place)(($this->player)('Lebih'), $this->operation);
    ($this->fill)($this->operation, ($this->player)('Lagi'), ['slot' => 'substitute'])->assertSessionHasErrors('slot');
    expect($this->operation->placements()->count())->toBe(5);
});

it('refuses a player who already has a team in the division', function () {
    $player = ($this->player)('Satu');
    ($this->place)($player, $this->operation);
    ($this->fill)($this->other, $player)->assertSessionHasErrors('player_id');
    expect($player->placements()->sole()->team_id)->toBe($this->operation->id);
});

it('refuses inactive players and staff', function () {
    ($this->fill)($this->warfare, ($this->player)('Pergi', ['status' => 'inactive']))->assertSessionHasErrors('player_id');
    ($this->fill)($this->warfare, ($this->player)('Pengurus', ['user_id' => User::factory()->create(['role' => 'management'])->id]))->assertForbidden();
    $this->assertDatabaseCount('division_placements', 0);
});

it('accepts a squad code only for warfare', function () {
    ($this->fill)($this->operation, ($this->player)('Satu'), ['squad_code' => 'A'])->assertSessionHasErrors('squad_code');
    ($this->fill)($this->warfare, ($this->player)('Dua'), ['squad_code' => str_repeat('A', 33)])->assertSessionHasErrors('squad_code');
    ($this->fill)($this->warfare, ($this->player)('Tiga'), ['slot' => 'coach'])->assertSessionHasErrors('slot');
    $this->assertDatabaseCount('division_placements', 0);
});

it('records who filled the slot', function () {
    $player = ($this->player)('Satu');
    ($this->fill)($this->warfare, $player);
    $log = ActivityLog::where(['module' => 'roster', 'action' => 'placement.create'])->sole();
    expect($log->subject_id)->toEqual($player->id)
        ->and($log->changes['before']['placements'])->toBe([])
        ->and($log->changes['after']['placements'])->toHaveCount(1);
});

it('denies members and role preview', function () {
    $player = ($this->player)('Satu');
    $this->withSession(['view_as' => 'user']);
    ($this->fill)($this->warfare, $player)->assertForbidden();
    $this->flushSession();
    $this->actingAs(User::factory()->create(['role' => 'user']));
    ($this->fill)($this->warfare, $player)->assertForbidden();
    $this->assertDatabaseCount('division_placements', 0);
});
