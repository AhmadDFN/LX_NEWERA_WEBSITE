<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Services\ActivityLogOutbox;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

class BackfillActivityLogOutbox extends Command
{
    protected $signature = 'lx:audit-outbox:backfill {--through= : Reviewed historical audit ID upper bound} {--limit=100}';

    protected $description = 'Stage a bounded batch of historical LX audit events';

    public function handle(): int
    {
        $through = filter_var($this->option('through'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if ($through === false || $limit === false) {
            $this->error('Provide a positive reviewed audit ID and a limit between 1 and 500.');

            return self::FAILURE;
        }

        $connection = (new ActivityLog)->getConnection();
        $missing = ActivityLog::query()->where('activity_logs.id', '<=', $through)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('activity_log_outbox')
                ->whereColumn('activity_log_outbox.activity_log_id', 'activity_logs.id'));
        $staged = 0;

        try {
            foreach ((clone $missing)->orderBy('activity_logs.id')->limit($limit)->get() as $log) {
                try {
                    ActivityLogOutbox::capture($log, $connection);
                    $staged++;
                } catch (UniqueConstraintViolationException $exception) {
                    if (! $connection->table('activity_log_outbox')->where('activity_log_id', $log->id)
                        ->where('event_id', 'lx-activity:'.$log->id)->exists()) {
                        throw $exception;
                    }
                }
            }

            $remaining = $missing->count();
        } catch (Throwable) {
            $this->error('Historical audit staging failed. The same upper bound can be retried.');

            return self::FAILURE;
        }

        $this->line(json_encode(['through' => $through, 'staged' => $staged, 'remaining' => $remaining], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
