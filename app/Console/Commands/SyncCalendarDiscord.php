<?php

namespace App\Console\Commands;

use App\Services\CalendarDiscordSync;
use Illuminate\Console\Command;

class SyncCalendarDiscord extends Command
{
    protected $signature = 'lx:calendar-sync-discord';

    protected $description = 'Reconcile changed calendar events that have already been published to Discord';

    public function handle(CalendarDiscordSync $sync): int
    {
        $sync->reconcile();

        return self::SUCCESS;
    }
}
