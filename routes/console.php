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