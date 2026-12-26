<?php

use App\Models\Division;
use App\Models\User;
use App\Services\GovernanceRules;
use App\Services\RosterWorkbook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

it('requires another XLSX preview when a changed quota still fits the whole batch', function () {
    $this->seed();
    $this->actingAs(User::factory()->create(['role' => 'management']));
    $division = Division::where('slug', 'operation')->sole();
    $teams = [$division->teams()->create(['name' => 'Impact A']), $division->teams()->create(['name' => 'Impact B'])];
    $header = RosterWorkbook::HEADERS;
    $rows = [$header];
    foreach ($teams as $team) {
        $rows[] = array_values(array_replace(array_fill_keys($header, ''), ['ign' => $team->name, 'pathway' => 'competitive', 'status' => 'active', 'operation_team' => $team->name, 'operation_slot' => 'starter']));
    }
    $bytes = RosterWorkbook::write($rows);
    $file = fn () => UploadedFile::fake()->createWithContent('roster.xlsx', $bytes);
    $url = '/management/roster/import';
    $this->post($url, ['workbook' => $file()])->assertSessionHasNoErrors()->assertSessionHas('roster_import_preview');
    $rules = GovernanceRules::current()['rules'];
    $rules['operation']['starter'] = 4;
    DB::table('governance_versions')->insert(['version' => 1, 'rules' => json_encode($rules), 'created_at' => now()]);
    $this->post($url, ['workbook' => $file(), 'commit' => true])->assertSessionHasErrors('workbook');
    $this->assertDatabaseCount('player_profiles', 0);
    $this->post($url, ['workbook' => $file()])->assertSessionHasNoErrors();
    $this->post($url, ['workbook' => $file(), 'commit' => true])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('player_profiles', 2);
});
