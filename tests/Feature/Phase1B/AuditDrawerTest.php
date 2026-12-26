<?php

use App\Models\ActivityLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('scopes selected audit detail to the filtered list without exposing raw rows', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/view-as', ['role' => 'user']);
    $this->delete('/view-as');
    $entry = ActivityLog::latest('id')->firstOrFail();
    $url = '/superadmin/logs/'.$entry->id;
    $this->actingAs($owner)->get('/superadmin/logs?selected='.$entry->id)
        ->assertInertia(fn (Assert $page) => $page->missing('logs.data.0.changes.before.username')->missing('logs.data.0.ip_address'));
    $this->getJson($url.'?tab=management&actor='.$manager->id)->assertOk()
        ->assertJsonPath('id', $entry->id)->assertJsonStructure(['changes' => ['before', 'after']])
        ->assertJsonMissingPath('ip_address');
    foreach (['tab=superadmin', 'tab=management&actor='.$owner->id, 'module=other', 'action=0'] as $filter) {
        $this->getJson($url.'?'.$filter)->assertNotFound();
    }
    $this->actingAs($manager)->getJson('/management/logs/'.$entry->id.'?tab=superadmin')->assertForbidden();
});
