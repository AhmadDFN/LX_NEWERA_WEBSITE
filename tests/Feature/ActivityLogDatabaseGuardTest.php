<?php

use App\Support\ActivityLogDatabaseGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function activityLogGuardFixture(array $overrides = []): int
{
    return DB::table('activity_logs')->insertGetId(array_merge([
        'actor_user_id' => null,
        'actor_snapshot' => json_encode(['username' => 'fixture-owner']),
        'actor_role' => 'superadmin',
        'module' => 'test',
        'action' => 'guard.fixture',
        'summary' => 'Synthetic audit fixture',
        'changes' => json_encode(['before' => [], 'after' => []]),
        'created_at' => now(),
    ], $overrides));
}

function skipUnlessMariaDbTriggersAreAvailable(): void
{
    if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
        test()->markTestSkipped('MariaDB/MySQL triggers are required for this database guard test.');
    }
}

it('creates and keeps both append-only triggers through repeat installation', function () {
    skipUnlessMariaDbTriggersAreAvailable();

    ActivityLogDatabaseGuard::install();

    expect(DB::table('information_schema.TRIGGERS')
        ->where('TRIGGER_SCHEMA', DB::connection()->getDatabaseName())
        ->where('EVENT_OBJECT_TABLE', 'activity_logs')
        ->whereIn('TRIGGER_NAME', ['activity_logs_reject_update', 'activity_logs_reject_delete'])
        ->count())->toBe(2);
});

it('recreates only a missing trigger after restore', function () {
    skipUnlessMariaDbTriggersAreAvailable();

    DB::unprepared('DROP TRIGGER IF EXISTS activity_logs_reject_delete');

    try {
        expect(Artisan::call('lx:install-activity-log-guards'))->toBe(0);

        expect(DB::table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', DB::connection()->getDatabaseName())
            ->where('EVENT_OBJECT_TABLE', 'activity_logs')
            ->whereIn('TRIGGER_NAME', ['activity_logs_reject_update', 'activity_logs_reject_delete'])
            ->count())->toBe(2);

        DB::unprepared('DROP TRIGGER IF EXISTS activity_logs_reject_update');
        DB::unprepared("CREATE TRIGGER activity_logs_reject_update BEFORE UPDATE ON activity_logs FOR EACH ROW SET NEW.action = 'tampered'");

        expect(Artisan::call('lx:install-activity-log-guards'))->toBe(1);
        expect(DB::table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TRIGGER_NAME', 'activity_logs_reject_update')
            ->value('ACTION_STATEMENT'))->toContain('tampered');
    } finally {
        DB::unprepared('DROP TRIGGER IF EXISTS activity_logs_reject_update');
        ActivityLogDatabaseGuard::install();
    }
});

it('fails closed when a named trigger definition is unexpected', function () {
    skipUnlessMariaDbTriggersAreAvailable();

    DB::unprepared('DROP TRIGGER IF EXISTS activity_logs_reject_update');
    DB::unprepared("CREATE TRIGGER activity_logs_reject_update BEFORE UPDATE ON activity_logs FOR EACH ROW SET NEW.action = 'tampered'");

    try {
        expect(fn () => ActivityLogDatabaseGuard::install())
            ->toThrow(LogicException::class, 'does not match the required append-only guard');

        expect(DB::table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TRIGGER_NAME', 'activity_logs_reject_update')
            ->value('ACTION_STATEMENT'))->toContain('tampered');
    } finally {
        DB::unprepared('DROP TRIGGER IF EXISTS activity_logs_reject_update');
        DB::unprepared("CREATE TRIGGER activity_logs_reject_update BEFORE UPDATE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Activity logs are append-only.'");
    }
});

it('fails closed when an expected trigger name belongs to another table', function () {
    skipUnlessMariaDbTriggersAreAvailable();

    DB::unprepared('DROP TRIGGER IF EXISTS activity_logs_reject_update');
    DB::unprepared("CREATE TRIGGER activity_logs_reject_update BEFORE UPDATE ON users FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Activity logs are append-only.'");

    try {
        expect(fn () => ActivityLogDatabaseGuard::install())
            ->toThrow(LogicException::class, 'does not match the required append-only guard');

        expect(DB::table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TRIGGER_NAME', 'activity_logs_reject_update')
            ->value('EVENT_OBJECT_TABLE'))->toBe('users');
    } finally {
        DB::unprepared('DROP TRIGGER IF EXISTS activity_logs_reject_update');
        DB::unprepared("CREATE TRIGGER activity_logs_reject_update BEFORE UPDATE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Activity logs are append-only.'");
    }
});

it('allows audit inserts but rejects update delete replace and duplicate key updates', function () {
    skipUnlessMariaDbTriggersAreAvailable();

    $id = activityLogGuardFixture();

    expect(DB::table('activity_logs')->where('id', $id)->value('action'))->toBe('guard.fixture');

    expect(fn () => DB::table('activity_logs')->where('id', $id)->update(['action' => 'tampered']))
        ->toThrow(PDOException::class, 'Activity logs are append-only.');

    expect(fn () => DB::table('activity_logs')->where('id', $id)->delete())
        ->toThrow(PDOException::class, 'Activity logs are append-only.');

    expect(fn () => DB::statement(
        'REPLACE INTO activity_logs (id, actor_snapshot, actor_role, module, action, summary, changes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, '{}', 'superadmin', 'test', 'replacement', 'Synthetic replacement', '{"before":[],"after":[]}', now()],
    ))->toThrow(PDOException::class, 'Activity logs are append-only.');

    expect(fn () => DB::statement(
        'INSERT INTO activity_logs (id, actor_snapshot, actor_role, module, action, summary, changes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE action = VALUES(action)',
        [$id, '{}', 'superadmin', 'test', 'upsert', 'Synthetic upsert', '{"before":[],"after":[]}', now()],
    ))->toThrow(PDOException::class, 'Activity logs are append-only.');

    expect(DB::table('activity_logs')->where('id', $id)->value('action'))->toBe('guard.fixture');
});

it('rejects activity log guard migration rollback before DDL', function () {
    skipUnlessMariaDbTriggersAreAvailable();

    expect(fn () => Artisan::call('migrate:rollback', ['--step' => 1]))
        ->toThrow(LogicException::class, 'Activity log database guards are forward-only.');

    expect(DB::table('migrations')->where('migration', '2026_12_13_000001_enforce_activity_logs_append_only')->exists())->toBeTrue()
        ->and(DB::table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', DB::connection()->getDatabaseName())
            ->where('EVENT_OBJECT_TABLE', 'activity_logs')
            ->whereIn('TRIGGER_NAME', ['activity_logs_reject_update', 'activity_logs_reject_delete'])
            ->count())->toBe(2);
});

it('skips database trigger installation on sqlite', function () {
    if (DB::connection()->getDriverName() !== 'sqlite') {
        test()->markTestSkipped('This compatibility test is specific to SQLite.');
    }

    ActivityLogDatabaseGuard::install();

    expect(Schema::hasTable('activity_logs'))->toBeTrue();
});
