<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('limits Discord diagnostics to the effective owner and exposes booleans only', function () {
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $manager = User::factory()->create(['role' => 'management']);
    $member = User::factory()->create(['role' => 'user']);
    $secret = str_repeat('x', 60);
    $key = str_repeat('a', 64);
    config([
        'izuna.enabled' => false,
        'izuna.application_id' => '111111111111111111',
        'izuna.public_key' => $key,
        'izuna.guild_id' => '222222222222222222',
        'izuna.channel_id' => '333333333333333333',
        'izuna.member_role_id' => '444444444444444444',
        'services.discord.calendar_webhook' => 'https://discord.com/api/webhooks/555555555555555555/'.$secret,
        'services.discord.calendar_channel_id' => '333333333333333333',
    ]);

    $this->get('/superadmin/discord')->assertRedirect(route('login'));
    $this->actingAs($member)->get('/superadmin/discord')->assertForbidden();
    $this->actingAs($manager)->get('/superadmin/discord')->assertForbidden();
    $this->actingAs($owner)->withSession(['view_as' => 'management'])->get('/superadmin/discord')->assertForbidden();
    $this->withSession(['view_as' => null])->get('/superadmin/discord')
        ->assertOk()
        ->assertDontSee($secret)
        ->assertDontSee($key)
        ->assertDontSee('111111111111111111')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/DiscordCenter')
            ->where('diagnostics.enabled', false)
            ->where('diagnostics.application_configured', true)
            ->where('diagnostics.public_key_configured', true)
            ->where('diagnostics.webhook_configured', true)
            ->where('diagnostics.destination_aligned', true)
            ->where('diagnostics.schema_ready', true)
            ->where('sync.synced', 0)
            ->missing('diagnostics.webhook_url'));
});
