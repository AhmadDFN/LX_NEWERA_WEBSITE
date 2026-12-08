<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('creates the missing sessions table', function () {
    $migration = require database_path('migrations/2026_12_08_000001_repair_missing_sessions_table.php');

    $migration->up();

    expect(Schema::getColumnListing('sessions'))->toBe([
        'id',
        'user_id',
        'ip_address',
        'user_agent',
        'payload',
        'last_activity',
    ]);
});

it('preserves an existing sessions table and row', function () {
    Schema::create('sessions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->foreignId('user_id')->nullable()->index();
        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();
        $table->longText('payload');
        $table->integer('last_activity')->index();
    });
    DB::table('sessions')->insert([
        'id' => 'kept-session',
        'payload' => 'preserve-this-payload',
        'last_activity' => 1,
    ]);
    $columns = Schema::getColumnListing('sessions');

    $migration = require database_path('migrations/2026_12_08_000001_repair_missing_sessions_table.php');

    $migration->up();

    expect(DB::table('sessions')->where('id', 'kept-session')->value('payload'))->toBe('preserve-this-payload');
    expect(Schema::getColumnListing('sessions'))->toBe($columns);
});

it('rejects rollback without dropping the sessions table', function () {
    Schema::create('sessions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->foreignId('user_id')->nullable()->index();
        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();
        $table->longText('payload');
        $table->integer('last_activity')->index();
    });
    DB::table('sessions')->insert([
        'id' => 'kept-session',
        'payload' => 'preserve-this-payload',
        'last_activity' => 1,
    ]);

    $migration = require database_path('migrations/2026_12_08_000001_repair_missing_sessions_table.php');

    expect(fn () => $migration->down())->toThrow(
        LogicException::class,
        'Session table repair is forward-only. Use a forward fix or restore a verified backup.',
    );
    expect(Schema::hasTable('sessions'))->toBeTrue();
    expect(DB::table('sessions')->where('id', 'kept-session')->value('payload'))->toBe('preserve-this-payload');
});
