<?php

use App\Models\User;
use App\Services\ActivityLogArchivePublisher;
use App\Services\ActivityLogger;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function makeSyntheticArchive(): void
{
    config(['database.connections.audit_archive' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]]);
    DB::purge('audit_archive');
    Schema::connection('audit_archive')->create('activity_log_archive', function (Blueprint $table): void {
        $table->string('event_id')->primary();
        $table->text('payload');
        $table->string('payload_sha256');
        $table->timestamp('received_at');
    });
}

function addSyntheticAudit(): object
{
    ActivityLogger::recordFor(Request::create('/'), User::factory()->create(), 'audit', 'synthetic.test', 'Archive fixture', null, null, [], []);

    return DB::table('activity_log_outbox')->latest('id')->first();
}

afterEach(fn () => DB::purge('audit_archive'));

it('publishes once and acknowledges a retry after the archive already committed', function () {
    makeSyntheticArchive();
    $entry = addSyntheticAudit();
    DB::connection('audit_archive')->table('activity_log_archive')->insert([
        'event_id' => $entry->event_id,
        'payload' => $entry->payload,
        'payload_sha256' => $entry->payload_sha256,
        'received_at' => now(),
    ]);

    expect(app(ActivityLogArchivePublisher::class)->publish(100))->toMatchArray(['delivered' => 1, 'pending' => 0])
        ->and(DB::connection('audit_archive')->table('activity_log_archive')->count())->toBe(1);
});

it('leaves an archive conflict pending and reports it', function () {
    makeSyntheticArchive();
    $entry = addSyntheticAudit();
    DB::connection('audit_archive')->table('activity_log_archive')->insert([
        'event_id' => $entry->event_id,
        'payload' => '{}',
        'payload_sha256' => hash('sha256', '{}'),
        'received_at' => now(),
    ]);

    expect(app(ActivityLogArchivePublisher::class)->publish(100))->toMatchArray(['delivered' => 0, 'pending' => 1, 'conflicts' => 1])
        ->and(DB::table('activity_log_outbox')->sole()->delivered_at)->toBeNull();
});

it('keeps an event pending when the archive cannot insert and delivers it after recovery', function () {
    makeSyntheticArchive();
    Schema::connection('audit_archive')->drop('activity_log_archive');
    addSyntheticAudit();

    expect(app(ActivityLogArchivePublisher::class)->publish(100))->toMatchArray(['delivered' => 0, 'pending' => 1, 'deferred' => 1]);

    makeSyntheticArchive();

    expect(app(ActivityLogArchivePublisher::class)->publish(100))->toMatchArray(['delivered' => 1, 'pending' => 0]);
});
