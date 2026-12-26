<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\User;
use App\Services\CalendarDiscordSync;
use App\Services\DiscordDestinations;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

const GENERAL_CHANNEL = '333333333333333333';

function divisionFixture(): array
{
    return [
        Division::firstOrCreate(['slug' => 'detonation'], ['name' => 'Detonation 5v5']),
        Division::firstOrCreate(['slug' => 'warfare'], ['name' => 'Havoc Warfare']),
        Division::firstOrCreate(['slug' => 'operation'], ['name' => 'Hazard Operations 3v3']),
    ];
}

/**
 * Configures the general calendar destination plus one channel/webhook per division.
 *
 * @param  list<string>  $slugs
 */
function routingDestinations(array $slugs = ['detonation', 'warfare', 'operation']): array
{
    config([
        'izuna.enabled' => true,
        'izuna.application_id' => '111111111111111111',
        'izuna.guild_id' => '222222222222222222',
        'izuna.channel_id' => GENERAL_CHANNEL,
        'izuna.allowed_role_ids' => ['444444444444444444'],
        'services.discord.enabled' => true,
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_channel_id' => GENERAL_CHANNEL,
        'services.discord.calendar_webhook' => 'https://discord.com/api/webhooks/801000000000000000/general-calendar-fixture-token-xxxxxxxxxxxx',
    ]);
    $map = [];
    foreach ($slugs as $i => $slug) {
        $map[$slug] = [
            'channel_id' => (string) (710000000000000000 + $i),
            'url' => 'https://discord.com/api/webhooks/'.(811000000000000000 + $i).'/fixture-token-'.$slug.'-'.str_repeat('x', 12),
        ];
        config([
            "services.discord.scrims.$slug.channel_id" => $map[$slug]['channel_id'],
            "services.discord.scrims.$slug.webhook" => $map[$slug]['url'],
        ]);
    }

    return $map;
}

/**
 * @param  array<string, array{webhook_id: string, channel_id: string, message_id: string}>  $map
 */
function fakeWebhooks(array $map): void
{
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($map) {
        foreach ($map as $url => $meta) {
            if ($request->method() === 'GET' && $request->url() === $url) {
                return Http::response(['id' => $meta['webhook_id'], 'channel_id' => $meta['channel_id'], 'type' => 1]);
            }
            if ($request->method() === 'POST' && $request->url() === $url.'?wait=true') {
                return Http::response(['id' => $meta['message_id'], 'channel_id' => $meta['channel_id']]);
            }
            if ($request->method() === 'PATCH' && $request->url() === $url.'/messages/'.$meta['message_id']) {
                return Http::response(['id' => $meta['message_id'], 'channel_id' => $meta['channel_id']]);
            }
        }

        return Http::response([], 404);
    });
}

function routingScrimEvent(Division $division, string $title = 'Routing QA scrim', array $overrides = []): CalendarEvent
{
    return CalendarEvent::create(array_replace([
        'title' => $title,
        'category' => 'scrim',
        'division_id' => $division->id,
        'status' => 'confirmed',
        'starts_at' => CarbonImmutable::now('UTC')->addHour(),
        'ends_at' => CarbonImmutable::now('UTC')->addHours(2),
        'version' => 1,
    ], $overrides));
}

function multiDivisionInteraction($test, string $channelId, string $name, array $roles = ['444444444444444444']): TestResponse
{
    $pair = sodium_crypto_sign_keypair();
    config(['izuna.public_key' => bin2hex(sodium_crypto_sign_publickey($pair))]);
    $payload = [
        'application_id' => '111111111111111111',
        'type' => 2,
        'guild_id' => '222222222222222222',
        'channel_id' => $channelId,
        'member' => ['roles' => $roles],
        'data' => ['type' => 1, 'name' => $name],
    ];
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $timestamp = (string) now()->timestamp;
    $signature = bin2hex(sodium_crypto_sign_detached($timestamp.$body, sodium_crypto_sign_secretkey($pair)));

    return $test->call('POST', '/api/discord/interactions', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_SIGNATURE_TIMESTAMP' => $timestamp,
        'HTTP_X_SIGNATURE_ED25519' => $signature,
    ], $body);
}

it('routes scrim publication to the division webhook and non-scrim events to the general calendar webhook', function () {
    [$detonation, $warfare, $operation] = divisionFixture();
    $map = routingDestinations();
    $urls = collect($map)->mapWithKeys(fn (array $meta, string $slug) => [$meta['url'] => [
        'webhook_id' => (string) (811000000000000000 + array_search($slug, array_keys($map), true)),
        'channel_id' => $meta['channel_id'],
        'message_id' => '90'.array_search($slug, array_keys($map), true).'01234567890123',
    ]])->all();
    $urls[config('services.discord.calendar_webhook')] = [
        'webhook_id' => '801000000000000000',
        'channel_id' => GENERAL_CHANNEL,
        'message_id' => '9033312345678901234',
    ];
    fakeWebhooks($urls);
    $warfareScrim = routingScrimEvent($warfare, 'Warfare routed scrim');
    $detonationScrim = routingScrimEvent($detonation, 'Detonation routed scrim');
    $internal = CalendarEvent::create([
        'title' => 'Internal QA meeting',
        'category' => 'meeting',
        'status' => 'confirmed',
        'starts_at' => CarbonImmutable::now('UTC')->addHour(),
        'ends_at' => CarbonImmutable::now('UTC')->addHours(2),
        'version' => 1,
    ]);

    $sync = app(CalendarDiscordSync::class);
    expect($sync->sync($warfareScrim->id, 1))->toBe('synced')
        ->and($sync->sync($detonationScrim->id, 1))->toBe('synced')
        ->and($sync->sync($internal->id, 1))->toBe('synced');

    $warfareRow = DB::table('calendar_discord_messages')->where('calendar_event_id', $warfareScrim->id)->sole();
    $detonationRow = DB::table('calendar_discord_messages')->where('calendar_event_id', $detonationScrim->id)->sole();
    $internalRow = DB::table('calendar_discord_messages')->where('calendar_event_id', $internal->id)->sole();
    expect($warfareRow->channel_id)->toBe($map['warfare']['channel_id'])
        ->and($detonationRow->channel_id)->toBe($map['detonation']['channel_id'])
        ->and($internalRow->channel_id)->toBe(GENERAL_CHANNEL);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && str_contains($request->url(), '811000000000000001')
        && str_contains($request->body(), 'Havoc Warfare')
        && ! str_contains($request->body(), 'fixture-token'));
});

it('refuses to publish scrims without a supported division and never falls back to the general channel', function () {
    [$detonation, $warfare, $operation] = divisionFixture();
    routingDestinations(['detonation', 'warfare']);
    fakeWebhooks([]);
    $orphan = routingScrimEvent($warfare, 'Orphan QA scrim', ['division_id' => null]);
    $unconfigured = routingScrimEvent($operation, 'Unconfigured QA scrim');
    Http::assertNothingSent();

    $sync = app(CalendarDiscordSync::class);
    expect($sync->sync($orphan->id, 1))->toBe('unroutable')
        ->and($sync->sync($unconfigured->id, 1))->toBe('unroutable');
    Http::assertNothingSent();
    expect(DB::table('calendar_discord_messages')->count())->toBe(0);
});

it('fails closed when destination mappings are duplicated or ambiguous', function () {
    divisionFixture();
    $resolver = app(DiscordDestinations::class);

    routingDestinations();
    // Two divisions sharing one channel is ambiguous.
    config(['services.discord.scrims.warfare.channel_id' => '710000000000000000']);
    expect($resolver->scrim('detonation'))->toBeNull()
        ->and($resolver->scrim('warfare'))->toBeNull()
        ->and($resolver->calendar())->toBeNull()
        ->and($resolver->slugForChannel('710000000000000000'))->toBeNull()
        ->and($resolver->any())->toBeFalse();

    // A scrim webhook reusing the calendar webhook is ambiguous.
    routingDestinations();
    config(['services.discord.scrims.warfare.webhook' => config('services.discord.calendar_webhook')]);
    expect($resolver->scrim('warfare'))->toBeNull()
        ->and($resolver->calendar())->toBeNull();

    // A scrim channel must never be the general command channel.
    routingDestinations();
    config(['services.discord.scrims.warfare.channel_id' => GENERAL_CHANNEL]);
    expect($resolver->scrim('warfare'))->toBeNull()
        ->and($resolver->slugForChannel(GENERAL_CHANNEL))->toBeNull();
});

it('blocks edits that would change a published event destination but allows same-destination edits and cancellation', function () {
    [$detonation, $warfare] = divisionFixture();
    $map = routingDestinations();
    $urls = [
        $map['warfare']['url'] => [
            'webhook_id' => '811000000000000001',
            'channel_id' => $map['warfare']['channel_id'],
            'message_id' => '901001234567890123',
        ],
    ];
    fakeWebhooks($urls);
    $event = routingScrimEvent($warfare, 'Locked QA scrim');
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasNoErrors();
    expect(DB::table('calendar_discord_messages')->sole()->channel_id)->toBe($map['warfare']['channel_id']);

    $payload = [
        'title' => 'Locked QA scrim',
        'category' => 'scrim',
        'division_id' => $warfare->id,
        'team_id' => null,
        'pic_user_id' => null,
        'opponent' => null,
        'format' => null,
        'starts_at' => $event->starts_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
        'ends_at' => $event->ends_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
        'status' => 'confirmed',
        'notes' => null,
        'version' => 1,
    ];
    // Changing the division would silently repoint the published message: refused.
    $this->patch('/management/calendar/'.$event->id, array_replace($payload, ['division_id' => $detonation->id]))
        ->assertSessionHasErrors('division_id');
    expect($event->fresh()->version)->toBe(1)
        ->and(DB::table('calendar_discord_messages')->sole()->message_id)->toBe('901001234567890123');

    // Same-destination edits remain allowed and mark the publication pending.
    $this->patch('/management/calendar/'.$event->id, array_replace($payload, ['status' => 'cancelled', 'version' => 1]))
        ->assertSessionHasNoErrors();
    expect($event->fresh()->version)->toBe(2)->and($event->fresh()->status)->toBe('cancelled');

    $this->artisan('lx:calendar-sync-discord')->assertSuccessful();
    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
        && $request->url() === $map['warfare']['url'].'/messages/901001234567890123'
        && str_contains($request->body(), 'Dibatalkan'));
});

it('parks an uncertain scrim create for review and never resends it', function () {
    [$detonation, $warfare] = divisionFixture();
    $map = routingDestinations();
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($map) {
        $url = $map['warfare']['url'];
        if ($request->method() === 'GET' && $request->url() === $url) {
            return Http::response(['id' => '811000000000000001', 'channel_id' => $map['warfare']['channel_id'], 'type' => 1]);
        }

        throw new ConnectionException('Fixture timeout');
    });
    $event = routingScrimEvent($warfare, 'Uncertain QA scrim');
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    $row = DB::table('calendar_discord_messages')->sole();
    expect($row->state)->toBe('review')->and($row->message_id)->toBeNull();
    $sent = Http::recorded()->count();
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    app(CalendarDiscordSync::class)->reconcile();
    Http::assertSentCount($sent);
});

it('parks a permanently rejected scrim create for review', function () {
    [$detonation, $warfare] = divisionFixture();
    $map = routingDestinations();
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($map) {
        $url = $map['warfare']['url'];
        if ($request->method() === 'GET' && $request->url() === $url) {
            return Http::response(['id' => '811000000000000001', 'channel_id' => $map['warfare']['channel_id'], 'type' => 1]);
        }
        if ($request->method() === 'POST' && $request->url() === $url.'?wait=true') {
            return Http::response(['message' => 'Unknown Webhook'], 404);
        }

        return Http::response([], 404);
    });
    $event = routingScrimEvent($warfare, 'Rejected QA scrim');
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasErrors('discord');
    $row = DB::table('calendar_discord_messages')->sole();
    expect($row->state)->toBe('review')
        ->and($row->error_code)->toBe('request_rejected');
});

it('never exposes webhook URLs, tokens or cross-division scrim data', function () {
    [$detonation, $warfare] = divisionFixture();
    $map = routingDestinations();
    $urls = [
        $map['warfare']['url'] => [
            'webhook_id' => '811000000000000001',
            'channel_id' => $map['warfare']['channel_id'],
            'message_id' => '901001234567890123',
        ],
    ];
    fakeWebhooks($urls);
    $event = routingScrimEvent($warfare, 'Warfare secret QA scrim');
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/management/calendar?date='.$event->starts_at->setTimezone('Asia/Jakarta')->toDateString())->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('discordAvailable', true)->where('events.0.discord_status', 'unpublished'));
    $this->post('/management/calendar/'.$event->id.'/discord', ['version' => 1])->assertSessionHasNoErrors();

    $warfareReply = multiDivisionInteraction($this, $map['warfare']['channel_id'], 'scrim')->assertOk()->json('data.content');
    $detonationReply = multiDivisionInteraction($this, $map['detonation']['channel_id'], 'scrim')->assertOk()->json('data.content');
    expect($warfareReply)->toContain('Warfare secret QA scrim')
        ->not->toContain('fixture-token', 'discord.com/api/webhooks')
        ->and($detonationReply)->not->toContain('Warfare secret QA scrim');

    // No log or audit trail stores the webhook URL or its token.
    expect(DB::table('activity_logs')->get()->contains(
        fn ($log) => str_contains((string) json_encode($log), 'fixture-token')
    ))->toBeFalse()
        ->and(DB::table('calendar_discord_messages')->get()->contains(
            fn ($row) => str_contains((string) json_encode($row), 'fixture-token')
        ))->toBeFalse();
});

it('parks published bindings for review when their destination is removed or changed, without HTTP calls', function () {
    [$detonation, $warfare] = divisionFixture();
    $map = routingDestinations();
    $urls = [
        $map['warfare']['url'] => [
            'webhook_id' => '811000000000000001',
            'channel_id' => $map['warfare']['channel_id'],
            'message_id' => '901001234567890123',
        ],
    ];
    fakeWebhooks($urls);
    $sync = app(CalendarDiscordSync::class);
    $changed = routingScrimEvent($warfare, 'Changed target QA scrim');
    $removed = routingScrimEvent($warfare, 'Removed target QA scrim');
    expect($sync->sync($changed->id, 1))->toBe('synced')
        ->and($sync->sync($removed->id, 1))->toBe('synced');
    expect(Http::recorded()->count())->toBe(4); // two destination checks + two creates
    $changedMessageId = DB::table('calendar_discord_messages')->where('calendar_event_id', $changed->id)->value('message_id');
    $removedMessageId = DB::table('calendar_discord_messages')->where('calendar_event_id', $removed->id)->value('message_id');

    // Webhook replaced by a different one: the binding is parked, the message ID survives.
    routingDestinations();
    config(['services.discord.scrims.warfare.webhook' => 'https://discord.com/api/webhooks/819999999999999999/fixture-token-warfare-'.str_repeat('y', 12)]);
    expect($sync->sync($changed->id))->toBe('review');
    $row = DB::table('calendar_discord_messages')->where('calendar_event_id', $changed->id)->sole();
    expect($row->state)->toBe('review')
        ->and($row->error_code)->toBe('destination_mismatch')
        ->and($row->message_id)->toBe($changedMessageId);

    // Mapping removed entirely: parked as unconfigured, message binding intact.
    config(['services.discord.scrims.warfare.webhook' => null, 'services.discord.scrims.warfare.channel_id' => null]);
    expect($sync->sync($removed->id))->toBe('review');
    $row = DB::table('calendar_discord_messages')->where('calendar_event_id', $removed->id)->sole();
    expect($row->state)->toBe('review')
        ->and($row->error_code)->toBe('destination_unconfigured')
        ->and($row->message_id)->toBe($removedMessageId);

    // No HTTP traffic happened while parked, and the scheduler does not resume parked rows.
    app(CalendarDiscordSync::class)->reconcile();
    Http::assertSentCount(4);
});

it('rejects partially configured duplicate channels before invalid targets are filtered out', function () {
    divisionFixture();
    routingDestinations();
    // Detonation declares warfare's channel but its webhook is malformed: the declared
    // duplicate alone must fail the whole configuration closed.
    config([
        'services.discord.scrims.detonation.channel_id' => config('services.discord.scrims.warfare.channel_id'),
        'services.discord.scrims.detonation.webhook' => 'https://example.test/not-a-discord-webhook',
    ]);
    $resolver = app(DiscordDestinations::class);
    expect($resolver->scrim('warfare'))->toBeNull()
        ->and($resolver->scrim('detonation'))->toBeNull()
        ->and($resolver->calendar())->toBeNull()
        ->and($resolver->any())->toBeFalse();
});
