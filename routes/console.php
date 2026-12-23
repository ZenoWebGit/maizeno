<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('hub:poll')->everyMinute()->withoutOverlapping(5);
Schedule::command('hub:sync-dictionaries')->dailyAt('04:30')->withoutOverlapping();
// The sheets written by hand on the shops change slowly: once a week is enough to keep the examples fresh.
Schedule::command('hub:import-catalog --queue')->weeklyOn(0, '03:10');

// The scheduler drains the queue, so the host needs no separate worker process: each minute a
// worker starts, finishes the waiting jobs and exits, and a new one starts only once it is gone.
// A worker stops taking jobs after 15 minutes and a job runs for at most 15 more, so the
// 35-minute lock outlives it.
Schedule::command('queue:work --stop-when-empty --max-time=900')->everyMinute()->withoutOverlapping(35);
