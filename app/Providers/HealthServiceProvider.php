<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Spatie\Health\Facades\Health;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\ScheduleCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Checks\Checks\PingCheck;

class HealthServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Health::checks([
            DatabaseCheck::new()->name('Koneksi Database Utama'),
            UsedDiskSpaceCheck::new()
                ->name('Kapasitas Penyimpanan Disk')
                ->warnWhenUsedSpaceIsAbovePercentage(75)
                ->failWhenUsedSpaceIsAbovePercentage(90),
            ScheduleCheck::new()
                ->name('Scheduler Cron Service')
                ->heartbeatMaxAgeInMinutes(2),
            DebugModeCheck::new()->name('Pemeriksaan Debug Mode'),
            EnvironmentCheck::new()->name('Pemeriksaan Environment'),
            PingCheck::new()
                ->name('Latency Aplikasi Web')
                ->url(rtrim(config('app.url', 'http://localhost'), '/') . '/up')
                ->timeout(2),
        ]);
    }
}
