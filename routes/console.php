<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('hub:poll')->everyMinute()->withoutOverlapping(5);
Schedule::command('hub:sync-dictionaries')->dailyAt('04:30')->withoutOverlapping();
