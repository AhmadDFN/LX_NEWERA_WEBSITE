<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use LogicException;
use stdClass;

class ActivityLogArchivePublisher
{
    public function publish(int $limit): array
    {
        $primary = (new ActivityLog)->getConnection();
        $archive = DB::connection('audit_archive');
        $this->verifyDestination($primary, $archive);

        $pending = $primary->table('activity_log_outbox')->whereNull('delivered_at');
        $result = ['delivered' => 0, 'deferred' => 0, 'conflicts' => 0];
        foreach ((clone $pending)->orderBy('last_attempt_at')->orderBy('id')->limit(max(1, min($limit, 500)))->get() as $entry) {
            try {
                $claimed = (clone $pending)->where('id', $entry->id)->where('attempts', $entry->attempts)
                    ->update(['attempts' => $entry->attempts + 1, 'last_attempt_at' => now()]);
                if ($claimed === 0) {
                    continue;
                }

                if (! $this->archive($archive, $entry)) {
                    $result['conflicts']++;

                    continue;
                }

                $result['delivered'] += (clone $pending)->where('id', $entry->id)
                    ->where('payload_sha256', $entry->payload_sha256)
                    ->update(['delivered_at' => now()]);
            } catch (QueryException) {
                $result['deferred']++;

                break;
            }
        }

        return $result + [
            'pending' => (clone $pending)->count(),
            'oldest_pending_at' => (clone $pending)->min('created_at'),
        ];
    }

    private function archive(Connection $archive, stdClass $entry): bool
    {
        if (! hash_equals($entry->payload_sha256, hash('sha256', $entry->payload))) {
            return false;
        }

        $table = $archive->table('activity_log_archive');

        try {
            $table->insert([
                'event_id' => $entry->event_id,
                'payload' => $entry->payload,
                'payload_sha256' => $entry->payload_sha256,
                'received_at' => now(),
            ]);

            return true;
        } catch (UniqueConstraintViolationException) {
            $stored = $archive->table('activity_log_archive')->where('event_id', $entry->event_id)->first();

            return $stored !== null
                && hash_equals($stored->payload_sha256, $entry->payload_sha256)
                && hash_equals($stored->payload_sha256, hash('sha256', $stored->payload));
        }
    }

    private function verifyDestination(Connection $primary, Connection $archive): void
    {
        if (app()->runningUnitTests() && $archive->getDriverName() === 'sqlite' && $primary->getPdo() !== $archive->getPdo()) {
            return;
        }

        $name = $archive->getDatabaseName();
        if (! in_array($archive->getDriverName(), ['mysql', 'mariadb'], true)
            || blank($archive->getConfig('host'))
            || blank($archive->getConfig('username'))
            || blank($archive->getConfig('password'))
            || blank($name)
            || strcasecmp($name, $primary->getDatabaseName()) === 0
            || $archive->getConfig('username') === $primary->getConfig('username')
            || $archive->selectOne('SELECT DATABASE() AS archive_database')->archive_database !== $name) {
            throw new LogicException('Configure a separate audit archive database and writer account.');
        }
    }
}
