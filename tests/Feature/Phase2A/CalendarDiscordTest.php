<?php

use App\Models\CalendarEvent;
use App\Models\User;
use App\Services\CalendarDiscordSync;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function calendarDiscordFixture(): array
{
    $url = 'https://discord.com/api/webhooks/123456789012345678/fixture-token-not-a-real-secret';
    $channel = '234567890123456789';
    $message = '345678901234567890';
    config([
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_webhook' => $url,
        'services.discord.calendar_channel_id' => $channel,
    ]);
    $manager = User::factory()->create(['role' => 'management']);
    $event = CalendarEvent::create([
        'title' => 'Fixture scrim @everyone',
        'category' => 'scrim',
        'starts_at' => '2026-12-20 13:00:00',
        'ends_at' => '2026-12-20 15:00:00',
        'status' => 'confirmed',
        'notes' => 'INTERNAL-NOTES-FIXTURE',
        'created_by' => $manager->id,
        'pic_user_id' => $manager->id,
        'version' => 1,
    ]);

    return [$url, $channel, $message, $manager, $event];
}

it('publishes only after explicit authorization and edits the same Discord message after calendar changes', function () {
    [$url, $channel, $message, $manager, $event] = calendarDiscordFixture();
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($url, $channel, $message) {
        if ($request->method() === 'GET' && $request->url() === $url) {
            return Http::response(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1]);
        }
        if (($request->method() === 'POST' && $request->url() === $url.'?wait=true')
            || ($request->method() === 'PATCH' && $request->url() === $url.'/messages/'.$message)) {
            return Http::response(['id' => $message, 'channel_id' => $channel]);
        }

        return Http::response([], 404);
    });
    $sync = app(CalendarDiscordSync::class);
    $sync->reconcile();
    Http::assertNothingSent();
    $member = User::factory()->create(['role' => 'user']);
    $this->actingAs($member)->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertForbidden();
    Http::assertNothingSent();
    $this->actingAs($manager)->get('/management/calendar?date=2026-12-20')->assertInertia(fn (Assert $page) => $page
        ->where('discordAvailable', true)->where('events.0.discord_status', 'unpublished'));
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasNoErrors();
    $row = DB::table('calendar_discord_messages')->sole();
    expect($row->message_id)->toBe($message);
    expect((int) $row->synced_version)->toBe(1);
    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request['allowed_mentions']['parse'] === []
        && ! str_contains($request->body(), 'INTERNAL-NOTES-FIXTURE')
        && str_contains($request->body(), '20:00'));
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasNoErrors();
    Http::assertSentCount(2);
    $event->update(['status' => 'cancelled', 'version' => 2]);
    $this->artisan('lx:calendar-sync-discord')->assertSuccessful();
    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
        && $request->url() === $url.'/messages/'.$message
        && str_contains($request->body(), 'Dibatalkan'));
    Http::assertSentCount(4);
    expect((int) DB::table('calendar_discord_messages')->sole()->synced_version)->toBe(2);
});

it('never retries an ambiguous initial Discord message creation', function () {
    [$url, $channel, $message, $manager, $event] = calendarDiscordFixture();
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($url, $channel) {
        if ($request->method() === 'GET' && $request->url() === $url) {
            return Http::response(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1]);
        }

        throw new ConnectionException('Fixture timeout');
    });
    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    expect(DB::table('calendar_discord_messages')->sole()->state)->toBe('review');
    $sent = Http::recorded()->count();
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    app(CalendarDiscordSync::class)->reconcile();
    Http::assertSentCount($sent);
    expect(DB::table('calendar_discord_messages')->sole()->message_id)->toBeNull();
});

it('refuses unconfigured and mismatched destinations without posting schedule data', function () {
    [$url, $channel, $message, $manager, $event] = calendarDiscordFixture();
    Http::preventStrayRequests();
    Http::fake([$url => Http::response(['id' => '123456789012345678', 'channel_id' => '456789012345678901', 'type' => 1])]);
    config(['services.discord.calendar_webhook' => 'https://example.test/api/webhooks/123456789012345678/fixture-token-not-a-real-secret']);
    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    Http::assertNothingSent();
    config(['services.discord.calendar_webhook' => $url]);
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 2])->assertSessionHasErrors('discord');
    Http::assertNothingSent();
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    Http::assertSentCount(1);
    expect(DB::table('calendar_discord_messages')->sole()->state)->toBe('review');
});
