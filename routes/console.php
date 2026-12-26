<?php

use App\Services\DiscordPolicy;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (DiscordPolicy::publicationEnabled()) {
    Schedule::command('lx:calendar-sync-discord')->everyMinute()->withoutOverlapping(5);
}
