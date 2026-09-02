<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sync:ekstrakurikuler')
    ->dailyAt('00:00')
    ->withoutOverlapping();

Schedule::command('backup:clean')->dailyAt('01:30');
Schedule::command('backup:run')->dailyAt('02:00');

// Cleanup file export background yang berumur > 24 jam
Schedule::command('exports:cleanup')->dailyAt('02:30');

// System Health Checks & Scheduler Heartbeat
Schedule::command(\Spatie\Health\Commands\RunHealthChecksCommand::class)->everyMinute();
Schedule::command(\Spatie\Health\Commands\ScheduleCheckHeartbeatCommand::class)->everyMinute();
