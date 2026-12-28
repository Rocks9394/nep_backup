<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;



Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule::call(function () {
//     file_put_contents(storage_path('logs/schedule-test.log'), now() . "\n", FILE_APPEND);
// })->everyMinute();


Schedule::command('reports:cleanup')
    ->dailyAt('01:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping(3600)
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scheduler.log'));

Schedule::command('delete:upload-history')
    ->dailyAt('02:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping(3600)
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scheduler.log'));
    
Schedule::command('schools:update-assessment')
    ->dailyAt('10:16')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping(3600)
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scheduler.log'));


/*
 * School rankings over the combined GoForFit and CISCE results. CISCE saves its totals at 01:00;
 * GoForFit ranks at 03:00, and also re-ranks the previous academic year in April and May while late results arrive.
 */
Schedule::command('rankings:build')
    ->dailyAt('03:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping(3600)
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scheduler.log'));

Schedule::command('rankings:build --previous')
    ->dailyAt('03:30')
    ->timezone('Asia/Kolkata')
    ->when(fn (): bool => in_array(now('Asia/Kolkata')->month, [4, 5], true))
    ->withoutOverlapping(3600)
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scheduler.log'));

/*
 * NATIONAL HEALTH REFRESH (added 23-12-2026): saves the national BMI distribution from the CISCE site every hour,
 * so the analytics dashboard reads the saved copy and never waits on the site when a page opens.
 */
Schedule::command('analytics:refresh-national-health')
    ->hourly()
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping(3600)
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scheduler.log'));
