<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Connection;

class ActivityLogOutbox
{
    public static function capture(ActivityLog $log, Connection $connection): void
    {
        $payload = json_encode([
            'version' => 1,
            'activity_log_id' => $log->id,
            'actor_user_id' => $log->actor_user_id,
            'actor_snapshot' => $log->actor_snapshot,
            'actor_role' => $log->actor_role,
            'module' => $log->module,
            'action' => $log->action,
            'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_id,
            'summary' => $log->summary,
            'changes' => $log->changes,
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at->utc()->toISOString(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $connection->table('activity_log_outbox')->insert([
            'activity_log_id' => $log->id,
            'event_id' => 'lx-activity:'.$log->id,
            'payload' => $payload,
            'payload_sha256' => hash('sha256', $payload),
            'created_at' => now(),
        ]);
    }
}
