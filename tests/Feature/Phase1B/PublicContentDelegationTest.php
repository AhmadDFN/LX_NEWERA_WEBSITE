<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('allows management to publish and withdraw landing content with audit attribution', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/management/content')->assertInertia(fn (Assert $page) => $page
        ->component('admin/Content')->where('area', 'management')->has('collections.legacy')->has('collections.achievements')->has('collections.sponsors'));

    $entries = [
        ['legacy', 'legacy_entries', ['phase' => 'QA', 'title' => 'Test history', 'body' => 'Synthetic test', 'display_order' => 10], 'is_verified', 'legacy'],
        ['achievements', 'achievements', ['title' => 'Test result', 'source_url' => 'https://example.com/result'], 'is_verified', 'achievements'],
        ['sponsors', 'sponsors', ['name' => 'Test sponsor'], 'is_active', 'sponsors'],
    ];

    foreach ($entries as [$section, $table, $payload, $flag, $prop]) {
        $this->post('/management/content/'.$section, $payload + [$flag => false])->assertSessionHasNoErrors();
        $id = DB::table($table)->sole()->id;
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has($prop, 0));
        $this->post('/management/content/'.$section.'/'.$id, $payload + [$flag => true])->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has($prop, 1));
        $this->post('/management/content/'.$section.'/'.$id, $payload + [$flag => false])->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has($prop, 0));
        $this->assertDatabaseCount($table, 1);
    }

    expect(ActivityLog::where('action', 'content.save')->where('actor_user_id', $manager->id)
        ->where('actor_role', 'management')->count())->toBe(9);
    $this->post('/management/content/achievements', ['title' => 'Unverified result', 'is_verified' => true])->assertSessionHasErrors('source_url');
    $this->post('/management/content/sponsors', ['name' => 'Invalid logo', 'logo_path' => 'http://example.com/logo.png', 'is_active' => true])->assertSessionHasErrors('logo_path');
    $this->post('/management/content/users', ['name' => 'Invalid section'])->assertNotFound();
    $this->post('/management/content/sponsors/999999', ['name' => 'Missing sponsor', 'is_active' => true])->assertNotFound();
});

it('blocks content changes during preview and audits the real owner after exit', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $manager = User::factory()->create(['role' => 'management']);
    $member = User::factory()->create(['role' => 'user']);
    $payload = ['name' => 'Test sponsor', 'is_active' => true];

    $this->get('/management/content')->assertRedirect(route('login'));
    $this->post('/management/content/sponsors', $payload)->assertRedirect(route('login'));
    $this->actingAs($member)->get('/management/content')->assertForbidden();
    $this->post('/management/content/sponsors', $payload)->assertForbidden();
    $this->actingAs($manager)->get('/superadmin/content')->assertForbidden();
    $this->post('/superadmin/content/sponsors', $payload)->assertForbidden();
    $this->withSession(['view_as' => 'user'])->get('/management/content')->assertForbidden();
    $this->post('/management/content/sponsors', $payload)->assertForbidden();
    $this->actingAs($owner)->withSession(['view_as' => 'management'])->get('/superadmin/content')->assertForbidden();
    $this->post('/superadmin/content/sponsors', $payload)->assertForbidden();
    $this->get('/management/content')->assertInertia(fn (Assert $page) => $page->where('area', 'management'));
    $this->assertDatabaseCount('sponsors', 0);
    $this->post('/management/content/sponsors', $payload)->assertForbidden();
    $this->assertDatabaseCount('sponsors', 0);
    $this->assertDatabaseMissing('activity_logs', ['action' => 'content.save']);
    $this->delete('/view-as')->assertRedirect('/superadmin');
    $this->post('/management/content/sponsors', $payload)->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('activity_logs', ['actor_user_id' => $owner->id, 'actor_role' => 'superadmin', 'action' => 'content.save']);

    $this->withSession(['view_as' => null])->get('/superadmin/content')->assertInertia(fn (Assert $page) => $page->where('area', 'superadmin'));
    $this->get('/management/content')->assertOk();
    $this->post('/superadmin/content/sponsors', ['name' => 'Owner test sponsor', 'is_active' => false])->assertSessionHasNoErrors();
    $this->withSession(['view_as' => 'user'])->post('/management/content/sponsors', $payload)->assertForbidden();
});
