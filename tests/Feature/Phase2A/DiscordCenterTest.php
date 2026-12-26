<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
        'izuna.allowed_role_ids' => ['444444444444444444'],
        'services.discord.enabled' => true,
        'services.discord.calendar_enabled' => false,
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
            ->where('diagnostics.role_configured', true)
            ->where('diagnostics.general_aligned', true)
            ->where('destinations.general.webhook_configured', true)
            ->where('destinations.general.route_ready', null)
            ->where('destinations.detonation.route_ready', null)
            ->where('destinations.warfare.sync.synced', 0)
            ->where('destinations.operation.sync.review', 0)
            ->where('diagnostics.schema_ready', true)
            ->where('sync.synced', 0)
            ->missing('diagnostics.webhook_url'));
});

it('reports per-division stored states without exposing destinations or making network calls', function () {
    Http::fake();
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $warfare = Division::firstOrCreate(['slug' => 'warfare'], ['name' => 'Havoc Warfare']);
    $secret = str_repeat('x', 60);
    config([
        'izuna.allowed_role_ids' => ['444444444444444444', 'invalid'],
        'izuna.channel_id' => '333333333333333333',
        'services.discord.enabled' => true,
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_channel_id' => null,
        'services.discord.calendar_webhook' => null,
        'services.discord.scrims.warfare.channel_id' => '666666666666666666',
        'services.discord.scrims.warfare.webhook' => 'https://discord.com/api/webhooks/555555555555555555/'.$secret,
    ]);
    foreach ([
        ['scrim', $warfare->id, 'synced'],
        ['scrim', null, 'review'],
        ['meeting', null, 'retry'],
    ] as [$category, $division, $state]) {
        $event = CalendarEvent::create([
            'title' => 'QA fixture',
            'category' => $category,
            'division_id' => $division,
            'starts_at' => '2026-12-20 13:00:00',
            'ends_at' => '2026-12-20 15:00:00',
            'status' => 'confirmed',
            'version' => 1,
        ]);
        DB::table('calendar_discord_messages')->insert([
            'calendar_event_id' => $event->id,
            'webhook_id' => '555555555555555555',
            'channel_id' => '666666666666666666',
            'message_id' => '777777777777777777',
            'state' => $state,
            'synced_version' => 1,
        ]);
    }

    $this->actingAs($owner)->get('/superadmin/discord')
        ->assertOk()
        ->assertDontSee($secret)
        ->assertDontSee('666666666666666666')
        ->assertDontSee('555555555555555555')
        ->assertDontSee('444444444444444444')
        ->assertInertia(fn (Assert $page) => $page
            ->where('diagnostics.role_configured', false)
            ->where('destinations.general.route_ready', false)
            ->where('destinations.warfare.route_ready', true)
            ->where('destinations.detonation.route_ready', false)
            ->where('destinations.warfare.sync.synced', 1)
            ->where('destinations.general.sync.retry', 1)
            ->where('unclassified.review', 1)
            ->where('sync.review', 1)
            ->where('sync.synced', 1)
            ->missing('destinations.warfare.webhook')
            ->missing('destinations.warfare.channel_id'));

    config(['services.discord.scrims.detonation.channel_id' => '666666666666666666']);
    $this->get('/superadmin/discord')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('destinations.warfare.route_ready', false));
    Http::assertNothingSent();
});
