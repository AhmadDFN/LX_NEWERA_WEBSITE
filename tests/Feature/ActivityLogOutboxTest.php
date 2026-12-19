<?php

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function recordOutboxAudit(User $actor): void
{
    ActivityLogger::recordFor(Request::create('/'), $actor, 'audit', 'synthetic.test', 'Outbox fixture', null, null, [], ['visible' => true]);
}

it('commits the audit event and outbox together', function () {
    $actor = User::factory()->create();

    recordOutboxAudit($actor);

    $log = DB::table('activity_logs')->where('action', 'synthetic.test')->sole();
    $pending = DB::table('activity_log_outbox')->where('activity_log_id', $log->id)->sole();

    expect(json_decode($pending->payload, true, flags: JSON_THROW_ON_ERROR)['action'])->toBe('synthetic.test')
        ->and($pending->payload_sha256)->toBe(hash('sha256', $pending->payload))
        ->and($pending->delivered_at)->toBeNull();
});

it('rolls back a business mutation and both audit writes in the outer transaction', function () {
    $actor = User::factory()->create(['name' => 'Before']);

    expect(fn () => DB::transaction(function () use ($actor): void {
        $actor->update(['name' => 'After']);
        recordOutboxAudit($actor);
        throw new RuntimeException('Synthetic rollback');
    }))->toThrow(RuntimeException::class, 'Synthetic rollback');

    expect($actor->refresh()->name)->toBe('Before')
        ->and(DB::table('activity_logs')->count())->toBe(0)
        ->and(DB::table('activity_log_outbox')->count())->toBe(0);
});

it('backfills a historical audit row within the reviewed boundary once', function () {
    $actor = User::factory()->create();
    recordOutboxAudit($actor);
    $id = DB::table('activity_logs')->sole()->id;
    DB::table('activity_log_outbox')->delete();
    recordOutboxAudit($actor);

    $this->artisan('lx:audit-outbox:backfill', ['--through' => $id])->assertExitCode(0);
    $this->artisan('lx:audit-outbox:backfill', ['--through' => $id])->assertExitCode(0);

    expect(DB::table('activity_log_outbox')->where('activity_log_id', $id)->count())->toBe(1)
        ->and(DB::table('activity_log_outbox')->count())->toBe(2);
});

it('rolls back a direct audit write if outbox capture fails', function () {
    if (DB::getDriverName() !== 'sqlite') {
        test()->markTestSkipped('This fixture uses transactional SQLite DDL.');
    }

    $actor = User::factory()->create();
    Schema::drop('activity_log_outbox');

    expect(fn () => recordOutboxAudit($actor))->toThrow(QueryException::class)
        ->and(DB::table('activity_logs')->count())->toBe(0);
});
