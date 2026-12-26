<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\FonnteConfig;
use App\Models\User;
use App\Services\FonnteAgendaPublisher;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

it('holds ambiguous Fonnte acknowledgements for review without resending', function (array|string $body) {
    Http::preventStrayRequests();
    Http::fake([FonnteAgendaPublisher::ENDPOINT => Http::response($body)]);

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

    $publisher = app(FonnteAgendaPublisher::class);
    expect($publisher->publish($event->id, 1))->toBe('review')
        ->and($publisher->publish($event->id, 1))->toBe('review')
        ->and(DB::table('calendar_fonnte_publications')->sole()->state)->toBe('review');
    Http::assertSentCount(1);
})->with([
    'missing id' => [['status' => true]],
    'empty ids' => [['status' => true, 'id' => []]],
    'blank id' => [['status' => true, 'id' => ['  ']]],
    'malformed JSON' => ['{"status":true'],
]);
