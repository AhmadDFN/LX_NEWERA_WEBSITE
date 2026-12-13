<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use LogicException;

class ActivityLogDatabaseGuard
{
    /**
     * @var array<string, array{event: string, statement: string}>
     */
    private const TRIGGERS = [
        'activity_logs_reject_update' => [
            'event' => 'UPDATE',
            'statement' => "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Activity logs are append-only.'",
        ],
        'activity_logs_reject_delete' => [
            'event' => 'DELETE',
            'statement' => "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Activity logs are append-only.'",
        ],
    ];

    public static function install(): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new LogicException("Activity log database guards do not support the [{$driver}] driver.");
        }

        $database = $connection->getDatabaseName();

        foreach (self::TRIGGERS as $name => $trigger) {
            $existing = $connection->selectOne(
                'SELECT EVENT_OBJECT_TABLE, EVENT_MANIPULATION, ACTION_TIMING, ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ? AND TRIGGER_NAME = ?',
                [$database, $name],
            );

            if ($existing !== null) {
                if (
                    $existing->EVENT_OBJECT_TABLE !== 'activity_logs'
                    || strtoupper($existing->EVENT_MANIPULATION) !== $trigger['event']
                    || strtoupper($existing->ACTION_TIMING) !== 'BEFORE'
                    || self::normalizeStatement($existing->ACTION_STATEMENT) !== self::normalizeStatement($trigger['statement'])
                ) {
                    throw new LogicException("Existing [{$name}] trigger does not match the required append-only guard.");
                }

                continue;
            }

            $event = $trigger['event'];
            $statement = $trigger['statement'];

            $connection->unprepared("CREATE TRIGGER `{$name}` BEFORE {$event} ON `activity_logs` FOR EACH ROW {$statement}");
        }
    }

    private static function normalizeStatement(string $statement): string
    {
        $normalized = strtolower(trim($statement));
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s*=\s*/', '=', $normalized) ?? $normalized;

        return rtrim($normalized, ';');
    }
}
