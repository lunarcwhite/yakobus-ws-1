<?php

use Illuminate\Console\Scheduling\Schedule;

it('includes only user asset directories and excludes temporary or local backup archives', function () {
    $includes = config('backup.backup.source.files.include');
    $excludes = config('backup.backup.source.files.exclude');

    expect($includes)->toBe([
        storage_path('app/public'),
        storage_path('app/private'),
    ])->and($includes)->not->toContain(base_path());

    expect($excludes)->toContain(storage_path('app/backup-temp'))
        ->and($excludes)->toContain(storage_path('app/private/livewire-tmp'))
        ->and($excludes)->toContain(storage_path('app/private/temp-imports'))
        ->and($excludes)->toContain(storage_path('app/private/exports'))
        ->and($excludes)->toContain(storage_path('app/private/' . config('backup.backup.name')))
        ->and($excludes)->toContain(storage_path('app/private/Laravel'));
});

it('configures backup monitoring and cleanup storage limit to 20 GB', function () {
    $monitorChecks = config('backup.monitor_backups.0.health_checks');
    $cleanupMaxMb = config('backup.cleanup.default_strategy.delete_oldest_backups_when_using_more_megabytes_than');

    expect($monitorChecks[\Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes::class])->toBe(20480)
        ->and($cleanupMaxMb)->toBe(20480);
});

it('resolves backup destination disks from configuration and environment', function () {
    $disks = config('backup.backup.destination.disks');

    expect($disks)->toBeArray()
        ->and($disks)->not->toBeEmpty()
        ->and(in_array('s3', $disks) || in_array('r2', $disks) || in_array('local', $disks))->toBeTrue();
});

it('configures s3 and r2 disks for cloudflare r2 compatibility', function () {
    $s3 = config('filesystems.disks.s3');
    $r2 = config('filesystems.disks.r2');

    expect($s3)->toBeArray()
        ->and($s3['driver'])->toBe('s3')
        ->and($s3['visibility'])->toBe('private')
        ->and($r2)->toBeArray()
        ->and($r2['driver'])->toBe('s3')
        ->and($r2['visibility'])->toBe('private');
});

it('registers separate daily only-db and weekly full backup schedule commands', function () {
    /** @var Schedule $schedule */
    $schedule = app(Schedule::class);

    $events = collect($schedule->events());

    // 1. backup:clean runs daily before backup at 23:45
    $cleanEvent = $events->first(fn ($event) => str_contains($event->command ?? '', 'backup:clean'));
    expect($cleanEvent)->not->toBeNull()
        ->and($cleanEvent->expression)->toBe('45 23 * * *')
        ->and($cleanEvent->withoutOverlapping)->toBeTrue();

    // 2. backup:run --only-db runs Mon-Sat at 00:00 (jam 12 malam)
    $dailyDbEvent = $events->first(fn ($event) => str_contains($event->command ?? '', 'backup:run --only-db'));
    expect($dailyDbEvent)->not->toBeNull()
        ->and($dailyDbEvent->expression)->toBe('0 0 * * 1,2,3,4,5,6')
        ->and($dailyDbEvent->withoutOverlapping)->toBeTrue();

    // 3. backup:run (full) runs weekly on Sunday at 00:00 (jam 12 malam)
    $weeklyFullEvent = $events->first(fn ($event) => str_contains($event->command ?? '', 'backup:run') && !str_contains($event->command ?? '', '--only-db'));
    expect($weeklyFullEvent)->not->toBeNull()
        ->and($weeklyFullEvent->expression)->toBe('0 0 * * 0')
        ->and($weeklyFullEvent->withoutOverlapping)->toBeTrue();

    // 4. backup:monitor runs daily at 03:00
    $monitorEvent = $events->first(fn ($event) => str_contains($event->command ?? '', 'backup:monitor'));
    expect($monitorEvent)->not->toBeNull()
        ->and($monitorEvent->expression)->toBe('0 3 * * *')
        ->and($monitorEvent->withoutOverlapping)->toBeTrue();
});

it('configures single transaction dump for mysql in database configuration', function () {
    $mysqlDump = config('database.connections.mysql.dump');

    expect($mysqlDump)->toBeArray()
        ->and($mysqlDump['use_single_transaction'])->toBeTrue();
});

it('configures gzip compressor for database dump to prevent storage bloat and timeouts', function () {
    $compressor = config('backup.backup.database_dump_compressor');

    expect($compressor)->toBe(\Spatie\DbDumper\Compressors\GzipCompressor::class);
});

it('normalizes empty archive password to null so encryption without password is not triggered', function () {
    $password = config('backup.backup.password');

    expect($password)->toBeNull();
});

it('configures filament backup plugin with sufficient job timeout', function () {
    /** @var \ShuvroRoy\FilamentSpatieLaravelBackup\FilamentSpatieLaravelBackupPlugin $plugin */
    $plugin = \Filament\Facades\Filament::getPanel('admin')->getPlugin('filament-spatie-backup');

    expect($plugin->getTimeout())->toBe(600);
});

it('prunes health history and clears pulse data weekly', function () {
    /** @var Schedule $schedule */
    $schedule = app(Schedule::class);

    $events = collect($schedule->events());

    $pruneEvent = $events->first(fn ($event) => str_contains($event->command ?? '', 'model:prune'));
    expect($pruneEvent)->not->toBeNull()
        ->and($pruneEvent->command)->toContain('Spatie\Health\Models\HealthCheckResultHistoryItem')
        ->and($pruneEvent->expression)->toBe('0 3 * * 0')
        ->and($pruneEvent->withoutOverlapping)->toBeTrue();

    $pulseEvent = $events->first(fn ($event) => str_contains($event->command ?? '', 'pulse:clear'));
    expect($pulseEvent)->not->toBeNull()
        ->and($pulseEvent->expression)->toBe('15 3 * * 0')
        ->and($pulseEvent->withoutOverlapping)->toBeTrue();
});

