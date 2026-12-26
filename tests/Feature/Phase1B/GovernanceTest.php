<?php

use App\Models\Division;
use App\Models\User;
use App\Services\GovernanceRules;
use Inertia\Testing\AssertableInertia as Assert;

it('requires a fresh impact preview even for governance rollback', function () {
    $url = '/api/superadmin/system/governance';
    $this->actingAs(User::factory()->create(['role' => 'management']))->postJson($url.'/preview')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']));
    $division = Division::where('slug', 'warfare')->firstOrFail();
    $team = $division->teams()->create(['name' => 'Governance test']);
    $rules = GovernanceRules::DEFAULTS;
    $rules['warfare']['starter'] = 18;
    $rules['interval'] = 10;
    $rules['deadline'] = 'start_game';
    $data = ['version' => 0, 'rules' => $rules];
    $this->postJson($url, $data)->assertUnprocessable();
    $preview = $this->postJson($url.'/preview', $data)->assertOk()->json('token');
    $team->update(['name' => 'Governance changed']);
    $this->postJson($url, $data + ['token' => $preview])->assertUnprocessable();
    $preview = $this->postJson($url.'/preview', $data)->assertOk()->json('token');
    $this->postJson($url, $data + ['token' => $preview])->assertOk();
    expect(GovernanceRules::quota('warfare')['starter'])->toBe(18)
        ->and(GovernanceRules::interval())->toBe(10)->and(GovernanceRules::deadline())->toBe('start_game');
    $this->postJson($url, $data + ['token' => $preview])->assertUnprocessable();
    $rollback = ['version' => 1, 'rollback' => 0];
    $preview = $this->postJson($url.'/preview', $rollback)->assertOk()->json('token');
    $this->postJson($url, $rollback + ['token' => $preview])->assertOk();
    expect(GovernanceRules::interval())->toBe(15);
    $this->get('/superadmin/system')->assertInertia(fn (Assert $page) => $page
        ->where('governance.version', 2)->has('recentConfiguration', 2)
        ->where('recentConfiguration.0.action', 'governance.rollback'));
    DB::table('governance_versions')->where('version', 1)->update(['rules' => '{}']);
    $this->postJson($url.'/preview', ['version' => 2, 'rollback' => 1])->assertUnprocessable();
});
