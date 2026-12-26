<?php

namespace App\Console\Commands;

use App\Services\CalendarDiscordSync;
use App\Services\DiscordPolicy;
use Illuminate\Console\Command;

class SyncCalendarDiscord extends Command
{
    protected $signature = 'lx:calendar-sync-discord';

    protected $description = 'Reconcile changed calendar events that have already been published to Discord';

    public function handle(CalendarDiscordSync $sync): int
    {
        if (! DiscordPolicy::publicationEnabled()) {
            $this->warn('Sinkronisasi Discord dinonaktifkan.');

            return self::FAILURE;
        }

        $sync->reconcile();

        return self::SUCCESS;
    }
}
