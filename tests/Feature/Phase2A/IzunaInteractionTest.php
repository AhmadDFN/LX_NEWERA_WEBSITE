<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config([
        'izuna.enabled' => true,
        'izuna.application_id' => '111111111111111111',
        'izuna.guild_id' => '222222222222222222',
        'izuna.channel_id' => '333333333333333333',
        'izuna.allowed_role_ids' => ['444444444444444444', '555555555555555555'],
        'services.discord.enabled' => true,
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_channel_id' => '333333333333333333',
        'services.discord.calendar_webhook' => 'https://discord.com/api/webhooks/666666666666666666/'.str_repeat('f', 24),
    ]);
});

function izunaInteraction($test, array $overrides = [], bool $tamper = false, int $age = 0): TestResponse
{
    $pair = sodium_crypto_sign_keypair();
    config(['izuna.public_key' => bin2hex(sodium_crypto_sign_publickey($pair))]);
    $payload = array_replace([
        'application_id' => '111111111111111111',
        'type' => 2,
        'guild_id' => '222222222222222222',
        'channel_id' => '333333333333333333',
        'member' => ['roles' => ['444444444444444444']],
        'data' => ['type' => 1, 'name' => 'help'],
    ], $overrides);
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $timestamp = (string) (now()->timestamp - $age);
    $signature = bin2hex(sodium_crypto_sign_detached($timestamp.$body, sodium_crypto_sign_secretkey($pair)));

    return $test->call('POST', '/api/discord/interactions', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_SIGNATURE_TIMESTAMP' => $timestamp,
        'HTTP_X_SIGNATURE_ED25519' => $signature,
    ], $tamper ? $body.' ' : $body);
}

it('fails closed when disabled and verifies signed raw bytes and timestamp before ping', function () {
    config(['izuna.enabled' => false]);
    izunaInteraction($this, ['type' => 1])->assertStatus(503);
    config(['izuna.enabled' => true]);
    $this->postJson('/api/discord/interactions', ['type' => 1])->assertUnauthorized();
    izunaInteraction($this, ['type' => 1], true)->assertUnauthorized();
    izunaInteraction($this, ['type' => 1], age: 301)->assertUnauthorized();
    izunaInteraction($this, ['type' => 1, 'application_id' => '555555555555555555'])->assertBadRequest();
    izunaInteraction($this, ['type' => 1])->assertOk()->assertExactJson(['type' => 1]);
});

it('rejects oversized request bodies before parsing them', function () {
    config(['izuna.public_key' => str_repeat('a', 64)]);
    $this->call('POST', '/api/discord/interactions', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], str_repeat('a', 65537))->assertUnauthorized();
});

it('limits commands to the configured guild, approved channels and allowlisted human roles', function () {
    $denied = 'Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.';
    foreach ([
        ['guild_id' => null],
        ['guild_id' => '909090909090909090'],
        ['member' => ['roles' => []]],
        // A bot or otherwise unlisted role alone never authorizes a command.
        ['member' => ['roles' => ['989898989898989898']]],
        ['member' => null],
    ] as $override) {
        izunaInteraction($this, $override)->assertOk()
            ->assertJsonPath('data.flags', 64)
            ->assertJsonPath('data.content', $denied);
    }
    izunaInteraction($this, ['channel_id' => '909090909090909090'])->assertOk()
        ->assertJsonPath('data.content', 'Perintah iZuna hanya tersedia di channel yang disetujui.');
    izunaInteraction($this, ['channel_id' => null])->assertOk()->assertJsonPath('data.content', $denied);
    izunaInteraction($this, ['member' => ['roles' => ['989898989898989898', '555555555555555555']]])
        ->assertOk()->assertJsonPath('data.flags', 64);
    izunaInteraction($this)->assertOk()->assertJsonPath('data.flags', 64)
        ->assertJsonPath('data.allowed_mentions.parse', []);
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'calendar']])->assertOk()
        ->assertJsonPath('data.content', 'Buka kalender LX: https://luxuryelite.web.id/calendar');
});

it('reads only explicitly published current non-scrim revisions in the general channel without private fields', function () {
    $now = CarbonImmutable::now('UTC');
    $fixture = [
        'category' => 'meeting',
        'status' => 'confirmed',
        'starts_at' => $now->addHour(),
        'ends_at' => $now->addHours(2),
        'notes' => 'PRIVATE QA NOTES',
        'version' => 1,
    ];
    foreach ([
        ['Published QA meeting', 'synced', 1, '333333333333333333', 'confirmed', 'meeting'],
        ['Unpublished QA meeting', null, 1, '333333333333333333', 'confirmed', 'meeting'],
        ['Stale QA meeting', 'synced', 0, '333333333333333333', 'confirmed', 'meeting'],
        ['Other channel QA meeting', 'synced', 1, '999999999999999999', 'confirmed', 'meeting'],
        ['Cancelled QA meeting', 'synced', 1, '333333333333333333', 'cancelled', 'meeting'],
        ['Aggregated QA scrim', 'synced', 1, '333333333333333333', 'confirmed', 'scrim'],
    ] as [$title, $state, $version, $channel, $status, $category]) {
        $event = CalendarEvent::create(array_replace($fixture, ['title' => $title, 'status' => $status, 'category' => $category]));
        if ($state !== null) {
            DB::table('calendar_discord_messages')->insert([
                'calendar_event_id' => $event->id,
                'webhook_id' => '666666666666666666',
                'channel_id' => $channel,
                'message_id' => '777777777777777777',
                'state' => $state,
                'synced_version' => $version,
            ]);
        }
    }
    $response = izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'schedule']])->assertOk();
    $message = $response->json('data.content');
    expect($message)->toContain('Published QA meeting')
        ->not->toContain('Unpublished', 'Stale QA', 'Other channel', 'Cancelled QA', 'Aggregated QA scrim', 'PRIVATE QA NOTES');
    // The general channel never exposes scrim aggregates; users are pointed to division channels.
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'scrim']])->assertOk()
        ->assertJsonPath('data.content', 'Jadwal scrim tidak ditampilkan di channel umum. Gunakan /scrim atau /nextscrim di channel divisi (Detonation, Warfare, Operation).');
    config(['services.discord.calendar_enabled' => false]);
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'schedule']])->assertOk()
        ->assertJsonPath('data.content', 'Jadwal Discord belum diaktifkan.');
});

it('answers division channels with only that division scrims in chronological WIB order', function () {
    $now = CarbonImmutable::parse('2026-12-20 16:30:00', 'UTC');
    $this->travelTo($now);
    $warfare = Division::firstOrCreate(['slug' => 'warfare'], ['name' => 'Havoc Warfare']);
    $detonation = Division::firstOrCreate(['slug' => 'detonation'], ['name' => 'Detonation 5v5']);
    config([
        'services.discord.scrims.warfare.channel_id' => '666666666666666666',
        'services.discord.scrims.warfare.webhook' => 'https://discord.com/api/webhooks/121212121212121212/'.str_repeat('t', 24),
        'services.discord.scrims.detonation.channel_id' => '777777777777777777',
        'services.discord.scrims.detonation.webhook' => 'https://discord.com/api/webhooks/131313131313131313/'.str_repeat('u', 24),
    ]);
    foreach ([
        ['Warfare ongoing scrim', 'scrim', $warfare->id, -15, 20, '666666666666666666', '121212121212121212'],
        ['Warfare tomorrow scrim', 'scrim', $warfare->id, 45, 90, '666666666666666666', '121212121212121212'],
        ['Warfare expired scrim', 'scrim', $warfare->id, -120, -60, '666666666666666666', '121212121212121212'],
        ['Warfare stale webhook scrim', 'scrim', $warfare->id, -15, 20, '666666666666666666', '888888888888888888'],
        ['Warfare non-scrim meeting', 'meeting', $warfare->id, 10, 20, '666666666666666666', '121212121212121212'],
        ['Detonation ongoing scrim', 'scrim', $detonation->id, -15, 20, '777777777777777777', '131313131313131313'],
        ['Warfare other-channel scrim', 'scrim', $warfare->id, -15, 20, '999999999999999999', '121212121212121212'],
    ] as [$title, $category, $divisionId, $start, $end, $channel, $webhookId]) {
        $event = CalendarEvent::create([
            'title' => $title,
            'category' => $category,
            'division_id' => $divisionId,
            'status' => 'confirmed',
            'starts_at' => $now->addMinutes($start),
            'ends_at' => $now->addMinutes($end),
            'version' => 1,
        ]);
        DB::table('calendar_discord_messages')->insert([
            'calendar_event_id' => $event->id,
            'webhook_id' => $webhookId,
            'channel_id' => $channel,
            'message_id' => '777777777777777777',
            'state' => 'synced',
            'synced_version' => 1,
        ]);
    }

    $scrim = izunaInteraction($this, ['channel_id' => '666666666666666666', 'data' => ['type' => 1, 'name' => 'scrim']])
        ->assertOk()->json('data.content');
    expect($scrim)->toContain('Jadwal scrim Warfare', 'Warfare ongoing scrim', 'Warfare tomorrow scrim')
        ->not->toContain('Warfare expired scrim', 'Warfare stale webhook scrim', 'Warfare non-scrim meeting',
            'Detonation ongoing scrim', 'Warfare other-channel scrim');

    $detonationScrim = izunaInteraction($this, ['channel_id' => '777777777777777777', 'data' => ['type' => 1, 'name' => 'scrim']])
        ->assertOk()->json('data.content');
    expect($detonationScrim)->toContain('Detonation ongoing scrim')->not->toContain('Warfare');

    $today = izunaInteraction($this, ['channel_id' => '666666666666666666', 'data' => ['type' => 1, 'name' => 'today']])
        ->assertOk()->json('data.content');
    expect($today)->toContain('Warfare ongoing scrim')->not->toContain('Warfare tomorrow scrim', 'Warfare non-scrim meeting');

    $next = izunaInteraction($this, ['channel_id' => '666666666666666666', 'data' => ['type' => 1, 'name' => 'nextscrim']])
        ->assertOk()->json('data.content');
    expect($next)->toContain('Warfare tomorrow scrim', '21 Dec 00:15')->not->toContain('Warfare ongoing scrim');
    $this->travelBack();
});

it('skips malformed stored dates instead of breaking the reply', function () {
    $now = CarbonImmutable::now('UTC');
    $good = CalendarEvent::create([
        'title' => 'Valid QA meeting',
        'category' => 'meeting',
        'status' => 'confirmed',
        'starts_at' => $now->addHour(),
        'ends_at' => $now->addHours(2),
        'version' => 1,
    ]);
    $malformed = [
        'title' => 'Malformed QA meeting',
        'category' => 'meeting',
        'status' => 'confirmed',
        'starts_at' => '0AAA-0A-0A 0A:0A:0A',
        'ends_at' => '9999-99-99 99:99:99',
        'version' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ];
    $eventIds = [$good->id];
    if (DB::connection()->getDriverName() === 'sqlite') {
        // SQLite permits malformed datetime text; exercise the defensive reader.
        $eventIds[] = (int) DB::table('calendar_events')->insertGetId($malformed);
    } else {
        // Strict MySQL rejects this data before the reader can encounter it.
        expect(fn () => DB::table('calendar_events')->insertGetId($malformed))
            ->toThrow(QueryException::class);
    }
    foreach ($eventIds as $eventId) {
        DB::table('calendar_discord_messages')->insert([
            'calendar_event_id' => $eventId,
            'webhook_id' => '666666666666666666',
            'channel_id' => '333333333333333333',
            'message_id' => '777777777777777777',
            'state' => 'synced',
            'synced_version' => 1,
        ]);
    }
    $response = izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'schedule']])->assertOk();
    expect($response->json('data.content'))->toContain('Valid QA meeting')->not->toContain('Malformed QA meeting');
});

it('bounds the Discord reply length', function () {
    $now = CarbonImmutable::now('UTC');
    for ($i = 0; $i < 5; $i++) {
        $event = CalendarEvent::create([
            'title' => str_repeat('L', DB::connection()->getDriverName() === 'sqlite' ? 400 : 120),
            'category' => 'meeting',
            'status' => 'confirmed',
            'starts_at' => $now->addHours($i + 1),
            'ends_at' => $now->addHours($i + 2),
            'version' => 1,
        ]);
        DB::table('calendar_discord_messages')->insert([
            'calendar_event_id' => $event->id,
            'webhook_id' => '666666666666666666',
            'channel_id' => '333333333333333333',
            'message_id' => '777777777777777777',
            'state' => 'synced',
            'synced_version' => 1,
        ]);
    }
    $content = izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'schedule']])->assertOk()->json('data.content');
    expect(mb_strlen($content))->toBeLessThanOrEqual(1800);
});

it('keeps general schedule commands disabled while the calendar channel mismatches the command channel', function () {
    $now = CarbonImmutable::now('UTC');
    $event = CalendarEvent::create([
        'title' => 'Mismatch QA meeting',
        'category' => 'meeting',
        'status' => 'confirmed',
        'starts_at' => $now->addHour(),
        'ends_at' => $now->addHours(2),
        'version' => 1,
    ]);
    DB::table('calendar_discord_messages')->insert([
        'calendar_event_id' => $event->id,
        'webhook_id' => '666666666666666666',
        'channel_id' => '333333333333333333',
        'message_id' => '777777777777777777',
        'state' => 'synced',
        'synced_version' => 1,
    ]);
    // Calendar publication points elsewhere: no general schedule data until explicitly authorized.
    config(['services.discord.calendar_channel_id' => '999999999999999999']);
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'schedule']])->assertOk()
        ->assertJsonPath('data.content', 'Jadwal Discord belum diaktifkan.');
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'today']])->assertOk()
        ->assertJsonPath('data.content', 'Jadwal Discord belum diaktifkan.');
});

it('parses the allowlist environment fail-closed with mixed, malformed and duplicate values', function () {
    $denied = 'Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.';
    // Simulate the real environment value, then re-evaluate the actual config file parser.
    $raw = '444444444444444444, not-a-snowflake ,444444444444444444';
    putenv("IZUNA_ALLOWED_ROLE_IDS=$raw");
    $_ENV['IZUNA_ALLOWED_ROLE_IDS'] = $raw;
    $_SERVER['IZUNA_ALLOWED_ROLE_IDS'] = $raw;
    $parsed = require config_path('izuna.php');
    // Malformed and duplicate tokens are preserved for validation, never silently filtered.
    expect($parsed['allowed_role_ids'])->toBe(['444444444444444444', 'not-a-snowflake', '444444444444444444']);
    config(['izuna.allowed_role_ids' => $parsed['allowed_role_ids']]);
    izunaInteraction($this)->assertOk()->assertJsonPath('data.content', $denied);
    // Duplicate entries make the whole list invalid.
    config(['izuna.allowed_role_ids' => ['444444444444444444', '444444444444444444']]);
    izunaInteraction($this)->assertOk()->assertJsonPath('data.content', $denied);
    // The legacy single member role must never restore access.
    config(['izuna.allowed_role_ids' => [], 'izuna.member_role_id' => '444444444444444444']);
    izunaInteraction($this)->assertOk()->assertJsonPath('data.content', $denied);
    putenv('IZUNA_ALLOWED_ROLE_IDS');
    unset($_ENV['IZUNA_ALLOWED_ROLE_IDS'], $_SERVER['IZUNA_ALLOWED_ROLE_IDS']);
});

it('rejects unsupported interactions and denies commands when required configuration is missing', function () {
    izunaInteraction($this, ['type' => 3])->assertBadRequest();
    izunaInteraction($this, ['data' => ['type' => 2, 'name' => 'help']])->assertOk()
        ->assertJsonPath('data.content', 'Perintah tidak didukung.');
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'unknown']])->assertOk()
        ->assertJsonPath('data.content', 'Perintah tidak dikenal. Gunakan /help.');
    $denied = 'Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.';
    // Empty or malformed allowlists are invalid configuration and must deny every command.
    config(['izuna.allowed_role_ids' => []]);
    izunaInteraction($this)->assertOk()->assertJsonPath('data.content', $denied);
    config(['izuna.allowed_role_ids' => ['123']]);
    izunaInteraction($this)->assertOk()->assertJsonPath('data.content', $denied);
});
