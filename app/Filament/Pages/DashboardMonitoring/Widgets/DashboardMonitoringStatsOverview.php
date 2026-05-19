<?php

namespace App\Filament\Pages\DashboardMonitoring\Widgets;

use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\QueryUtils;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Schemas\Components\Group;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardMonitoringStatsOverview extends BaseWidget
{
    use HasPageShield;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        // 1. Total Project / Program Kerja dengan Access Control
        $projectQuery = ProgramKerja::query();
        QueryUtils::applyAccessControl($projectQuery);
        $totalProjects = $projectQuery->count();
        $projectTrend = QueryUtils::getTrendData($projectQuery, 7);

        // 2. Total Event / Tanggal Pelaksanaan dengan Access Control (menggunakan relasi programKerja)
        $eventQuery = TanggalPelaksanaanKegiatan::query();
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $totalEvents = $eventQuery->count();
        $eventTrend = QueryUtils::getTrendData($eventQuery, 7);

        return [
            Group::make([
                Stat::make('Total Project / Program Kerja', $totalProjects)
                    ->chart($projectTrend)
                    ->color('primary')
                    ->description('Program Kerja yang terdaftar & ter-filter hak akses')
                    ->descriptionIcon('heroicon-m-briefcase')
                    ->url('/admin/program-kerjas'),

                Stat::make('Total Event / Tanggal Pelaksanaan', $totalEvents)
                    ->chart($eventTrend)
                    ->color('success')
                    ->description('Tanggal Pelaksanaan yang terdaftar & ter-filter hak akses')
                    ->descriptionIcon('heroicon-m-calendar-days')
                    ->url('/admin/tanggal-pelaksanaan-kegiatans'),
            ])->columns(2)->columnSpanFull(),
        ];
    }
}
