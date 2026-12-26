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
        'services.discord.enabled' => true,
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_webhook' => $url,
        'services.discord.calendar_channel_id' => $channel,
    ]);
    $manager = User::factory()->create(['role' => 'management']);
    $event = CalendarEvent::create([
        'title' => 'Fixture internal @everyone',
        'category' => 'internal',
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

it('enters review instead of retrying when a permanent Discord create rejection occurs', function () {
    [$url, $channel, $message, $manager, $event] = calendarDiscordFixture();
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($url, $channel) {
        if ($request->method() === 'GET' && $request->url() === $url) {
            return Http::response(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1]);
        }
        if ($request->method() === 'POST' && $request->url() === $url.'?wait=true') {
            return Http::response(['message' => 'Unknown Webhook'], 404);
        }

        return Http::response([], 404);
    });
    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    $row = DB::table('calendar_discord_messages')->sole();
    expect($row->state)->toBe('review')
        ->and($row->error_code)->toBe('request_rejected')
        ->and($row->message_id)->toBeNull()
        ->and($row->retry_at)->toBeNull();
    $sent = Http::recorded()->count();
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    app(CalendarDiscordSync::class)->reconcile();
    Http::assertSentCount($sent);
});

it('enters review and stops cron reconciliation when the destination check rejects permanently', function () {
    [$url, $channel, $message, $manager, $event] = calendarDiscordFixture();
    Http::preventStrayRequests();
    Http::fakeSequence()
        ->push(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1])
        ->push(['id' => $message, 'channel_id' => $channel])
        ->push(['message' => 'Unknown Webhook'], 404);
    $sync = app(CalendarDiscordSync::class);
    expect($sync->sync($event->id, 1))->toBe('synced');
    $event->update(['status' => 'cancelled', 'version' => 2]);
    expect($sync->sync($event->id))->toBe('review');
    $row = DB::table('calendar_discord_messages')->sole();
    expect($row->state)->toBe('review')
        ->and($row->error_code)->toBe('destination_unavailable')
        ->and($row->message_id)->toBe($message);
    $sent = Http::recorded()->count();
    $this->artisan('lx:calendar-sync-discord')->assertSuccessful();
    $this->artisan('lx:calendar-sync-discord')->assertSuccessful();
    Http::assertSentCount($sent);
});

it('keeps retrying recoverable 429 rate limits and remote failures', function () {
    [$url, $channel, $message, $manager, $event] = calendarDiscordFixture();
    Http::preventStrayRequests();
    Http::fakeSequence()
        ->push(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1])
        ->push(['message' => 'You are being rate limited.', 'retry_after' => 1], 429, ['Retry-After' => '1'])
        ->push(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1])
        ->push(['id' => $message, 'channel_id' => $channel]);
    $sync = app(CalendarDiscordSync::class);
    expect($sync->sync($event->id, 1))->toBe('retry');
    $row = DB::table('calendar_discord_messages')->sole();
    expect($row->state)->toBe('retry')
        ->and($row->error_code)->toBe('rate_limited')
        ->and($row->retry_at)->not->toBeNull();
    DB::table('calendar_discord_messages')->where('calendar_event_id', $event->id)->update(['retry_at' => null]);
    // A first message may only be created by an explicit privileged publication, never by cron.
    expect($sync->sync($event->id, 1))->toBe('synced');
    expect((int) DB::table('calendar_discord_messages')->sole()->synced_version)->toBe(1);
});

it('retries a remote outage on published events without losing the message binding', function () {
    [$url, $channel, $message, $manager, $event] = calendarDiscordFixture();
    Http::preventStrayRequests();
    // One ordered sequence: fakes are merged, so a second fakeSequence() would never replace the first.
    Http::fakeSequence()
        ->push(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1])
        ->push(['id' => $message, 'channel_id' => $channel])
        ->push(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1])
        ->push(['message' => 'Bad Gateway'], 502)
        ->push(['id' => '123456789012345678', 'channel_id' => $channel, 'type' => 1])
        ->push(['id' => $message, 'channel_id' => $channel]);
    $sync = app(CalendarDiscordSync::class);
    expect($sync->sync($event->id, 1))->toBe('synced');
    $event->update(['status' => 'cancelled', 'version' => 2]);
    expect($sync->sync($event->id))->toBe('retry');
    $row = DB::table('calendar_discord_messages')->sole();
    expect($row->state)->toBe('retry')
        ->and($row->error_code)->toBe('remote_unavailable')
        ->and($row->message_id)->toBe($message);
    DB::table('calendar_discord_messages')->update(['retry_at' => null]);
    expect($sync->sync($event->id))->toBe('synced');
    expect(DB::table('calendar_discord_messages')->sole()->message_id)->toBe($message);
});
