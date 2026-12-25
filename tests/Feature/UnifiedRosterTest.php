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

it('keeps placement pagination and honors role preview', function () {
    config(['lx.enforce_privileged_authentication' => false]);
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/management/players?tab=placement')
        ->assertInertia(fn (Assert $page) => $page->component('admin/Roster')->where('activeTab', 'placement')->has('divisions')->has('profiles.data')->where('profiles.first_page_url', fn ($url) => str_contains($url, 'tab=placement')));
    $this->get('/management/roster/import')->assertInertia(fn (Assert $page) => $page->component('admin/Import')->has('enabled'));
    $this->withSession(['view_as' => 'user'])->get('/management/players')->assertForbidden();
});
