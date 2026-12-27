<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('keeps guests on the public roster and members in the workspace', function () {
    $this->get('/roster')->assertInertia(fn (Assert $page) => $page->component('Roster/Index'));
    $this->actingAs(User::factory()->create(['role' => 'user']))->get('/roster')
        ->assertInertia(fn (Assert $page) => $page->component('Roster/Workspace')->has('categories', 6)->missing('accounts')->missing('profiles'));
    foreach (['players', 'roster', 'roster/import'] as $path) {
        $this->get('/management/'.$path)->assertForbidden();
    }
});

it('sends the old placement tab to the unplaced category and honors role preview', function () {
    config(['lx.enforce_privileged_authentication' => false]);
    $this->actingAs(User::factory()->create(['role' => 'management']));
    foreach (['players', 'roster'] as $path) {
        $this->get("/management/{$path}?tab=placement")->assertRedirect('/management/roster?category=unplaced');
    }
    $this->get('/management/players')->assertInertia(fn (Assert $page) => $page->component('admin/Roster')->where('activeTab', 'players')->has('divisions')->has('profiles.data'));
    $this->get('/management/roster/import')->assertInertia(fn (Assert $page) => $page->component('admin/Import')->has('enabled'));
    $this->withSession(['view_as' => 'user'])->get('/management/players')->assertForbidden();
});
