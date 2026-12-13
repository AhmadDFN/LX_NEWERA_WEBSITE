<?php

namespace App\Console\Commands;

use App\Services\ActivityLogArchivePublisher;
use Illuminate\Console\Command;
use Throwable;

class PublishActivityLogOutbox extends Command
{
    protected $signature = 'lx:audit-outbox:publish {--limit=100}';

    protected $description = 'Publish a bounded batch of pending LX audit events';

    public function handle(ActivityLogArchivePublisher $publisher): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if ($limit === false) {
            $this->error('Limit must be between 1 and 500.');

            return self::FAILURE;
        }

        try {
            $result = $publisher->publish($limit);
        } catch (Throwable) {
            $this->error('Audit delivery unavailable. Check the archive connection and schema.');

            return self::FAILURE;
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR));

        return $result['deferred'] || $result['conflicts'] ? self::FAILURE : self::SUCCESS;
    }
}
