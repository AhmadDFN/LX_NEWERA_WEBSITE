<?php

use App\Models\User;
use App\Services\CalendarDiscordSync;
use App\Services\DiscordDestinations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

beforeEach(function () {
    Http::preventStrayRequests();
    Http::fake();
    config([
        'izuna.enabled' => true,
        'izuna.public_key' => str_repeat('a', 64),
        'izuna.application_id' => '111111111111111111',
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_channel_id' => '222222222222222222',
        'services.discord.calendar_webhook' => 'https://discord.com/api/webhooks/333333333333333333/'.str_repeat('x', 24),
    ]);
});

it('holds inbound Discord even when provider flags are enabled', function () {
    $this->postJson('/api/discord/interactions', ['type' => 1])->assertNotFound();
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $this->actingAs($owner)->get('/superadmin/discord')->assertNotFound();
    $this->post('/management/calendar/1/discord')->assertNotFound();
    Http::assertNothingSent();
});

it('holds manual and scheduled Discord reconciliation', function () {
    $this->artisan('lx:calendar-sync-discord')->assertFailed();
    expect(collect(Schedule::events())->pluck('command')->implode(' '))->not->toContain('lx:calendar-sync-discord');
    Http::assertNothingSent();
});

it('blocks direct Discord services unless explicitly released', function ($enabled) {
    config(['services.discord.enabled' => $enabled]);
    expect(app(DiscordDestinations::class)->any())->toBeFalse();
    $sync = app(CalendarDiscordSync::class);
    expect($sync->available())->toBeFalse()
        ->and($sync->sync(1))->toBe('disabled');
    $sync->reconcile();
    Http::assertNothingSent();
})->with([false, null, 'true', 1]);
