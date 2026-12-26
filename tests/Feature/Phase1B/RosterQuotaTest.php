<?php

use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\GovernanceRules;
use App\Services\RosterWorkbook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed();
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $this->division = Division::where('slug', 'operation')->sole();
    $this->first = $this->division->teams()->create(['name' => 'Quota A']);
    $this->second = $this->division->teams()->create(['name' => 'Quota B']);
    $rules = GovernanceRules::current()['rules'];
    $rules['operation']['starter'] = 1;
    DB::table('governance_versions')->update(['rules' => json_encode($rules)]);
});

it('preserves excess placements but blocks additions even to the other slot', function () {
    $placement = ['division_id' => $this->division->id, 'team_id' => $this->first->id, 'slot' => 'starter'];
    foreach (['One', 'Two'] as $ign) {
        $player = PlayerProfile::create(['ign' => $ign, 'pathway' => 'competitive']);
        $player->placements()->create($placement);
    }
    $data = ['ign' => 'Edited', 'pathway' => 'competitive', 'status' => 'active', 'placements' => [$placement]];
    $this->patch('/management/roster/'.$player->id, $data)->assertSessionHasNoErrors();
    $data['ign'] = 'Three';
    $data['placements'][0]['slot'] = 'substitute';
    $this->post('/management/players', $data)->assertSessionHasErrors('placements.0.slot');
    $this->assertDatabaseCount('division_placements', 2);
    Storage::fake('local');
    $this->post('/management/roster/'.$player->id, [
        '_method' => 'PATCH', 'ign' => 'Photo', 'pathway' => 'competitive', 'status' => 'active',
        'placements' => json_encode([$placement]), 'avatar' => UploadedFile::fake()->image('avatar.png', 50, 50),
    ])->assertSessionHasNoErrors();
    expect($player->fresh()->avatar_path)->not->toBeNull();
    $data['placements'][0]['team_id'] = $this->second->id;
    $this->post('/management/roster', $data)->assertSessionHasNoErrors();
    $this->get('/management/roster?tab=teams')->assertInertia(fn (Assert $page) => $page
        ->where('base', '/management/roster')->where('capacities.operation.starter', 1));
});

it('previews slot impact and rejects the whole batch if remaining capacity shrinks', function () {
    $header = RosterWorkbook::HEADERS;
    $rows = [$header];
    foreach ([$this->first, $this->second] as $team) {
        $rows[] = array_values(array_replace(array_fill_keys($header, ''), ['ign' => $team->name, 'pathway' => 'competitive', 'status' => 'active', 'operation_team' => $team->name, 'operation_slot' => 'starter']));
    }
    $bytes = RosterWorkbook::write($rows);
    $file = fn () => UploadedFile::fake()->createWithContent('roster.xlsx', $bytes);
    $zip = new ZipArchive;
    $upload = $file();
    $zip->open($upload->getRealPath());
    expect($zip->getFromName('xl/worksheets/sheet2.xml'))->toContain('Operation starter 1 / substitute 2');
    $zip->close();
    $url = '/management/roster/import';
    $this->post($url, ['workbook' => $file()])->assertSessionHasNoErrors()
        ->assertSessionHas('roster_import_preview', fn ($rows) => str_contains($rows[0]['teams'][0], 'starter 0 → 1/1'));
    $player = PlayerProfile::create(['ign' => 'Existing', 'pathway' => 'competitive']);
    $player->placements()->create(['division_id' => $this->division->id, 'team_id' => $this->second->id, 'slot' => 'starter']);
    $this->post($url, ['workbook' => $file(), 'commit' => true])->assertSessionHasErrors('rows.3.placements.0.slot');
    $this->assertDatabaseCount('player_profiles', 1);
});

it('accepts two independent teams per division and previews warfare squad zero', function () {
    $headers = RosterWorkbook::HEADERS;
    $rows = [$headers];
    foreach (['warfare', 'detonation', 'operation'] as $mode) {
        $division = Division::where('slug', $mode)->sole();
        foreach (['A', 'B'] as $suffix) {
            $team = $division->teams()->firstOrCreate(['name' => 'Quota '.$suffix]);
            $rows[] = array_values(array_replace(array_fill_keys($headers, ''), [
                'ign' => $mode.$suffix, 'pathway' => 'competitive', 'status' => 'active',
                $mode.'_team' => $team->name, $mode.'_slot' => 'starter',
                'warfare_squad' => $mode === 'warfare' ? '0' : '',
            ]));
        }
    }
    $bytes = RosterWorkbook::write($rows);
    $file = fn () => UploadedFile::fake()->createWithContent('roster.xlsx', $bytes);
    $url = '/management/roster/import';
    $this->post($url, ['workbook' => $file()])->assertSessionHasNoErrors()
        ->assertSessionHas('roster_import_preview', fn ($rows) => str_contains($rows[0]['teams'][0], 'Skuad 0'));
    $this->withHeader('X-Inertia', 'true')->post($url, ['workbook' => $file(), 'commit' => true])->assertRedirect('/management/roster');
    $this->assertDatabaseCount('division_placements', 6);
});
