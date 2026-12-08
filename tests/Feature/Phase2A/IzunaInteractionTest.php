<?php

use App\Models\CalendarEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config([
        'izuna.enabled' => true,
        'izuna.application_id' => '111111111111111111',
        'izuna.guild_id' => '222222222222222222',
        'izuna.channel_id' => '333333333333333333',
        'izuna.member_role_id' => '444444444444444444',
        'services.discord.calendar_enabled' => true,
        'services.discord.calendar_channel_id' => '333333333333333333',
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

it('limits commands to the configured guild channel and role and replies privately', function () {
    foreach ([
        ['guild_id' => null],
        ['guild_id' => '555555555555555555'],
        ['channel_id' => '555555555555555555'],
        ['member' => ['roles' => []]],
    ] as $override) {
        izunaInteraction($this, $override)->assertOk()
            ->assertJsonPath('data.flags', 64)
            ->assertJsonPath('data.content', 'Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.');
    }
    izunaInteraction($this)->assertOk()->assertJsonPath('data.flags', 64)
        ->assertJsonPath('data.allowed_mentions.parse', []);
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'calendar']])->assertOk()
        ->assertJsonPath('data.content', 'Buka kalender LX: https://luxuryelite.web.id/calendar');
});

it('reads only explicitly published current revisions in the approved channel without private fields', function () {
    $now = CarbonImmutable::now('UTC');
    $fixture = [
        'category' => 'scrim',
        'status' => 'confirmed',
        'starts_at' => $now->addHour(),
        'ends_at' => $now->addHours(2),
        'notes' => 'PRIVATE QA NOTES',
        'version' => 1,
    ];
    foreach ([
        ['Published QA scrim', 'synced', 1, '333333333333333333', 'confirmed'],
        ['Unpublished QA scrim', null, 1, '333333333333333333', 'confirmed'],
        ['Stale QA scrim', 'synced', 0, '333333333333333333', 'confirmed'],
        ['Other channel QA scrim', 'synced', 1, '555555555555555555', 'confirmed'],
        ['Cancelled QA scrim', 'synced', 1, '333333333333333333', 'cancelled'],
    ] as [$title, $state, $version, $channel, $status]) {
        $event = CalendarEvent::create(array_replace($fixture, ['title' => $title, 'status' => $status]));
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
    expect($message)->toContain('Published QA scrim')
        ->not->toContain('Unpublished QA scrim', 'Stale QA scrim', 'Other channel QA scrim', 'Cancelled QA scrim', 'PRIVATE QA NOTES');
    config(['services.discord.calendar_enabled' => false]);
    izunaInteraction($this, ['data' => ['type' => 1, 'name' => 'schedule']])->assertOk()
        ->assertJsonPath('data.content', 'Jadwal Discord belum diaktifkan.');
});
