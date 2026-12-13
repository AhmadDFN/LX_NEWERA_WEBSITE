<?php

namespace App\Console\Commands;

use App\Support\ActivityLogDatabaseGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class InstallActivityLogGuards extends Command
{
    protected $signature = 'lx:install-activity-log-guards';

    protected $description = 'Install and verify append-only database guards for activity_logs';

    public function handle(): int
    {
        try {
            ActivityLogDatabaseGuard::install();
        } catch (Throwable $exception) {
            Log::error('Activity log guards could not be verified or installed.', [
                'exception_class' => $exception::class,
            ]);
            $this->error('Activity log guards could not be verified or installed. Keep application traffic closed and inspect the server log.');

            return self::FAILURE;
        }

        $this->info('Activity log append-only guards are installed and verified.');

        return self::SUCCESS;
    }
}
