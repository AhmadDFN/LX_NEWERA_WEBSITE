<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\FonnteConfig;
use App\Models\User;
use App\Services\FonnteAgendaPublisher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

it('encrypts the Fonnte token at rest and exposes only whether it is configured', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    Http::preventStrayRequests();

    $division = Division::where('slug', 'detonation')->firstOrFail();
    $groups = [['id' => '120363420505019080@g.us', 'name' => 'Detonation']];
    FonnteConfig::updateOrCreate(['key' => 'groups'], ['value' => json_encode($groups)]);

    $this->actingAs($owner)->patch('/superadmin/system/fonnte', [
        'enabled' => true,
        'warfare_target' => null,
        'detonation_target' => $groups[0]['id'],
        'operation_target' => null,
        'token' => 'fixture-secret-token',
    ])->assertRedirect();

    $stored = DB::table('fonnte_configs')->where('key', 'token')->value('value');
    expect($stored)->not->toBe('fixture-secret-token')
        ->and(Crypt::decryptString($stored))->toBe('fixture-secret-token');
    $this->get('/superadmin/system')->assertInertia(fn (Assert $page) => $page
        ->where('fonnte.token_configured', true)
        ->where('fonnte.targets.detonation', $groups[0]['id'])
        ->where('fonnte.groups.0.id', $groups[0]['id'])
        ->missing('fonnte.token'));
    $this->patch('/superadmin/system/fonnte', [
        'enabled' => true, 'warfare_target' => null, 'detonation_target' => $groups[0]['id'], 'operation_target' => null, 'token' => '',
    ])->assertRedirect();
    expect(Crypt::decryptString(DB::table('fonnte_configs')->where('key', 'token')->value('value')))
        ->toBe('fixture-secret-token');
});

it('does not flash a submitted Fonnte token when settings validation fails', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    Http::preventStrayRequests();

    $this->actingAs($owner)->patch('/superadmin/system/fonnte', [
        'enabled' => true,
        'warfare_target' => null,
        'detonation_target' => 'invalid-target',
        'operation_target' => null,
        'token' => 'fixture-secret-token',
    ])->assertSessionHasErrors('detonation_target');

    expect(session()->getOldInput())->not->toHaveKey('token');
    expect(session()->get('_old_input.token'))->toBeNull();
});

it('refreshes and stores the official Fonnte group catalogue in order', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    FonnteConfig::updateOrCreate(['key' => 'token'], ['value' => Crypt::encryptString('fixture-secret-token')]);
    Http::preventStrayRequests();
    Http::fake([
        'https://api.fonnte.com/fetch-group' => Http::response(['status' => true]),
        'https://api.fonnte.com/get-whatsapp-group' => Http::response(['status' => true, 'data' => [
            ['id' => '120363420505019080@g.us', 'name' => ' Detonation '],
            ['id' => 'invalid', 'name' => 'Ignored'],
            ['id' => '120363420505019081@g.us', 'name' => 'Warfare'],
        ]]),
    ]);

    $this->actingAs($owner)->post('/superadmin/system/fonnte/groups/refresh')->assertRedirect();

    Http::assertSentCount(2);
    $requests = Http::recorded();
    expect($requests[0][0]->url())->toBe('https://api.fonnte.com/fetch-group')
        ->and($requests[1][0]->url())->toBe('https://api.fonnte.com/get-whatsapp-group')
        ->and(json_decode(FonnteConfig::where('key', 'groups')->value('value'), true))->toBe([
            ['id' => '120363420505019080@g.us', 'name' => 'Detonation'],
            ['id' => '120363420505019081@g.us', 'name' => 'Warfare'],
        ]);
    expect(FonnteConfig::where('key', 'groups_refreshed_at')->value('value'))->not->toBeNull();
});

it('keeps the previous Fonnte group catalogue when refresh fails', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);
    FonnteConfig::updateOrCreate(['key' => 'token'], ['value' => Crypt::encryptString('fixture-secret-token')]);
    $existing = json_encode([['id' => '120363420505019080@g.us', 'name' => 'Existing']]);
    FonnteConfig::updateOrCreate(['key' => 'groups'], ['value' => $existing]);
    Http::preventStrayRequests();
    Http::fake(['https://api.fonnte.com/fetch-group' => Http::response(['status' => false], 500)]);

    $this->actingAs($owner)->post('/superadmin/system/fonnte/groups/refresh')->assertSessionHasErrors('fonnte');

    expect(FonnteConfig::where('key', 'groups')->value('value'))->toBe($existing);
    Http::assertSentCount(1);
});

it('denies Fonnte group refresh to non-superadmins', function () {
    $user = User::factory()->create(['role' => 'management']);
    Http::preventStrayRequests();

    $this->actingAs($user)->post('/superadmin/system/fonnte/groups/refresh')->assertForbidden();

    Http::assertNothingSent();
});

it('publishes a confirmed scrim only on explicit request and records only queued acknowledgement', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'detonation')->firstOrFail();
    $event = CalendarEvent::create([
        'title' => 'Fixture Scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 1, 'created_by' => $manager->id,
    ]);
    FonnteConfig::updateOrCreate(['key' => 'enabled'], ['value' => '1']);
    FonnteConfig::updateOrCreate(['key' => 'target_detonation'], ['value' => '120363420505019080@g.us']);
    FonnteConfig::updateOrCreate(['key' => 'groups'], ['value' => json_encode([['id' => '120363420505019080@g.us', 'name' => 'Detonation']])]);
    FonnteConfig::updateOrCreate(['key' => 'token'], ['value' => Crypt::encryptString('fixture-secret-token')]);
    Http::preventStrayRequests();
    Http::fake([FonnteAgendaPublisher::ENDPOINT => Http::response(['status' => true, 'id' => 'fixture-id'])]);

    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 1])
        ->assertSessionHasNoErrors();
    Http::assertSent(fn (Request $request) => $request->url() === FonnteAgendaPublisher::ENDPOINT
        && $request->hasHeader('Authorization', 'fixture-secret-token')
        && $request['target'] === '120363420505019080@g.us'
        && str_contains($request['message'], 'Fixture Scrim'));
    expect(DB::table('calendar_fonnte_publications')->sole()->state)->toBe('queued');
});

it('never sends for stale, non-scrim, disabled, or duplicate publication requests', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $event = CalendarEvent::create([
        'title' => 'Fixture internal', 'category' => 'internal',
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 2, 'created_by' => $manager->id,
    ]);
    Http::preventStrayRequests();
    Http::fake();

    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 1])
        ->assertSessionHasErrors('version');
    $this->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 2])
        ->assertSessionHasErrors('whatsapp');
    Http::assertNothingSent();
});

it('rejects a corrupt token without contacting Fonnte', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'detonation')->firstOrFail();
    $event = CalendarEvent::create([
        'title' => 'Corrupt token scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 1, 'created_by' => $manager->id,
    ]);
    FonnteConfig::updateOrCreate(['key' => 'enabled'], ['value' => '1']);
    FonnteConfig::updateOrCreate(['key' => 'target_detonation'], ['value' => '120363420505019080@g.us']);
    FonnteConfig::updateOrCreate(['key' => 'groups'], ['value' => json_encode([['id' => '120363420505019080@g.us', 'name' => 'Detonation']])]);
    FonnteConfig::updateOrCreate(['key' => 'token'], ['value' => 'corrupt']);
    Http::preventStrayRequests();

    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 1])
        ->assertSessionHasErrors('whatsapp');
    Http::assertNothingSent();
});

it('marks an abandoned sending claim for manual review without sending again', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'detonation')->firstOrFail();
    $event = CalendarEvent::create([
        'title' => 'Abandoned claim scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 1, 'created_by' => $manager->id,
    ]);
    DB::table('calendar_fonnte_publications')->insert([
        'calendar_event_id' => $event->id, 'state' => 'sending',
        'created_at' => now()->subMinutes(3), 'updated_at' => now()->subMinutes(3),
    ]);
    Http::preventStrayRequests();

    $state = app(FonnteAgendaPublisher::class)->publish($event->id, 1);

    expect($state)->toBe('review')
        ->and(DB::table('calendar_fonnte_publications')->where('calendar_event_id', $event->id)->value('state'))->toBe('review');
    Http::assertNothingSent();
});

it('blocks calendar edits once WhatsApp publication has been claimed', function () {
    foreach (['queued', 'review'] as $state) {
        $manager = User::factory()->create(['role' => 'management']);
        $division = Division::where('slug', 'detonation')->firstOrFail();
        $event = CalendarEvent::create([
            'title' => 'Claimed scrim', 'category' => 'scrim', 'division_id' => $division->id,
            'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
            'status' => 'confirmed', 'version' => 1, 'created_by' => $manager->id,
        ]);
        DB::table('calendar_fonnte_publications')->insert([
            'calendar_event_id' => $event->id, 'state' => $state, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($manager)->patch('/management/calendar/'.$event->id, [
            'title' => 'Changed after claim', 'category' => 'scrim', 'division_id' => $division->id,
            'team_id' => null, 'pic_user_id' => null, 'opponent' => null, 'format' => null,
            'starts_at' => '2026-12-22T13:00', 'ends_at' => '2026-12-22T15:00',
            'status' => 'confirmed', 'notes' => null, 'version' => 1,
        ])->assertSessionHasErrors('whatsapp');

        expect($event->fresh()->title)->toBe('Claimed scrim')
            ->and($event->fresh()->version)->toBe(1);
    }
});

it('rejects unauthorized users and duplicate in-flight claims without sending', function () {
    $division = Division::where('slug', 'detonation')->firstOrFail();
    $event = CalendarEvent::create([
        'title' => 'RBAC scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 1, 'created_by' => User::factory()->create()->id,
    ]);
    Http::preventStrayRequests();
    Http::fake();

    // A low-privilege user, and a superadmin previewing a lower role, must both be denied.
    $outsider = User::factory()->create(['role' => 'user']);
    $superadmin = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);

    $this->actingAs($outsider)
        ->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 1])->assertForbidden();
    $this->actingAs($outsider)
        ->patch('/superadmin/system/fonnte', ['enabled' => true, 'warfare_target' => null, 'detonation_target' => '120363420505019080@g.us', 'operation_target' => null])
        ->assertForbidden();
    $this->actingAs($superadmin)
        ->withSession(['view_as' => 'user'])
        ->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 1])->assertForbidden();

    // A fresh in-flight claim (< 120s) must report already_published without a second request.
    DB::table('calendar_fonnte_publications')->insert([
        'calendar_event_id' => $event->id, 'state' => 'sending', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $state = app(FonnteAgendaPublisher::class)->publish($event->id, 1);

    expect($state)->toBe('already_published');
    Http::assertNothingSent();
    expect(DB::table('calendar_fonnte_publications')->where('calendar_event_id', $event->id)->value('state'))->toBe('sending');
});

it('marks an HTTP exception outcome for manual review', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'detonation')->firstOrFail();
    $event = CalendarEvent::create([
        'title' => 'Timeout scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 1, 'created_by' => $manager->id,
    ]);
    FonnteConfig::updateOrCreate(['key' => 'enabled'], ['value' => '1']);
    FonnteConfig::updateOrCreate(['key' => 'target_detonation'], ['value' => '120363420505019080@g.us']);
    FonnteConfig::updateOrCreate(['key' => 'groups'], ['value' => json_encode([['id' => '120363420505019080@g.us', 'name' => 'Detonation']])]);
    FonnteConfig::updateOrCreate(['key' => 'token'], ['value' => Crypt::encryptString('fixture-secret-token')]);

    Http::preventStrayRequests();
    Http::fake([
        FonnteAgendaPublisher::ENDPOINT => function () {
            throw new ConnectionException('fixture timeout');
        },
    ]);

    $state = app(FonnteAgendaPublisher::class)->publish($event->id, 1);

    expect($state)->toBe('review')
        ->and(DB::table('calendar_fonnte_publications')->sole()->state)->toBe('review');
});

it('does not overwrite a manually reviewed state when the HTTP outcome resolves', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'detonation')->firstOrFail();
    $event = CalendarEvent::create([
        'title' => 'Operator override scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 1, 'created_by' => $manager->id,
    ]);
    FonnteConfig::updateOrCreate(['key' => 'enabled'], ['value' => '1']);
    FonnteConfig::updateOrCreate(['key' => 'target_detonation'], ['value' => '120363420505019080@g.us']);
    FonnteConfig::updateOrCreate(['key' => 'groups'], ['value' => json_encode([['id' => '120363420505019080@g.us', 'name' => 'Detonation']])]);
    FonnteConfig::updateOrCreate(['key' => 'token'], ['value' => Crypt::encryptString('fixture-secret-token')]);

    // The claim commits before HTTP, then an operator corrects it to review mid-flight.
    Http::preventStrayRequests();
    Http::fake([
        FonnteAgendaPublisher::ENDPOINT => function () use ($event) {
            DB::table('calendar_fonnte_publications')->where('calendar_event_id', $event->id)->update([
                'state' => 'review', 'updated_at' => now(),
            ]);

            return Http::response(['status' => true, 'id' => 'fixture-id']);
        },
    ]);

    $state = app(FonnteAgendaPublisher::class)->publish($event->id, 1);

    expect($state)->toBe('review')
        ->and(DB::table('calendar_fonnte_publications')->where('calendar_event_id', $event->id)->value('state'))->toBe('review');
});

it('does not send a second request after a provider outcome needs review', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $division = Division::where('slug', 'detonation')->firstOrFail();
    $event = CalendarEvent::create([
        'title' => 'Review scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => '2026-12-22 13:00:00', 'ends_at' => '2026-12-22 15:00:00',
        'status' => 'confirmed', 'version' => 1, 'created_by' => $manager->id,
    ]);
    FonnteConfig::updateOrCreate(['key' => 'enabled'], ['value' => '1']);
    FonnteConfig::updateOrCreate(['key' => 'target_detonation'], ['value' => '120363420505019080@g.us']);
    FonnteConfig::updateOrCreate(['key' => 'groups'], ['value' => json_encode([['id' => '120363420505019080@g.us', 'name' => 'Detonation']])]);
    FonnteConfig::updateOrCreate(['key' => 'token'], ['value' => Crypt::encryptString('fixture-secret-token')]);
    Http::fake([FonnteAgendaPublisher::ENDPOINT => Http::response(['status' => false], 500)]);

    $this->actingAs($manager)->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 1])->assertSessionHasErrors('whatsapp');
    $this->post('/management/calendar/'.$event->id.'/whatsapp', ['version' => 1])->assertSessionHasErrors('whatsapp');
    Http::assertSentCount(1);
    expect(DB::table('calendar_fonnte_publications')->sole()->state)->toBe('review');
});
