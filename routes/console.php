<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal rutin sesuai docs/system-design/operations.md §7 (zona waktu Asia/Makassar / WITA).
Schedule::command('nusawarga:imports:cleanup')->everyFifteenMinutes();
Schedule::command('queue:prune-failed --hours=720')->hourly();

Schedule::command('backup:run')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('02:30')->withoutOverlapping();

Schedule::command('nusawarga:notifications:cleanup')->dailyAt('03:00');
