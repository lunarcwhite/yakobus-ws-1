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

// Pembersihan arsip backup kedaluwarsa sebelum pencadangan malam
Schedule::command('backup:clean')
    ->dailyAt('23:45')
    ->withoutOverlapping();

// Backup database harian (--only-db) setiap Senin - Sabtu jam 12 malam (00:00)
Schedule::command('backup:run --only-db')
    ->days([1, 2, 3, 4, 5, 6])
    ->at('00:00')
    ->withoutOverlapping();

// Backup penuh (database & berkas) mingguan setiap Minggu jam 12 malam (00:00)
Schedule::command('backup:run')
    ->sundays()
    ->at('00:00')
    ->withoutOverlapping();

// Monitoring kesehatan dan batas umur backup setiap hari
Schedule::command('backup:monitor')
    ->dailyAt('03:00')
    ->withoutOverlapping();

// Cleanup file export background yang berumur > 24 jam
Schedule::command('exports:cleanup')->dailyAt('02:30');

// Sinkronisasi push notifikasi approval & tugas aktif ke Portal SSO
Schedule::command('sso:sync-notifications')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// System Health Checks & Scheduler Heartbeat
Schedule::command(\Spatie\Health\Commands\RunHealthChecksCommand::class)->everyMinute();
Schedule::command(\Spatie\Health\Commands\ScheduleCheckHeartbeatCommand::class)->everyMinute();

// Pangkas histori health check lama (config keep_history_for_days = 5 hari)
Schedule::command('model:prune', [
    '--model' => \Spatie\Health\Models\HealthCheckResultHistoryItem::class,
])->sundays()->at('03:00')->withoutOverlapping();

// Bersihkan data monitoring Laravel Pulse setiap minggu
Schedule::command('pulse:clear')->sundays()->at('03:15')->withoutOverlapping();
