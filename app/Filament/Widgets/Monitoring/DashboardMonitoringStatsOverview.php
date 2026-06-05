<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\ProgramKerja\ProgramKerjaStat;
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
        $projectQuery = ProgramKerjaStat::getProgramKerjaStats();
        $totalProjects = $projectQuery->count();

        // 2. Total Event / Tanggal Pelaksanaan dengan Access Control (menggunakan relasi programKerja)
        $eventQuery = TanggalPelaksanaanKegiatan::query();
        $totalEvents = QueryUtils::applyAccessControl($eventQuery, 'programKerja')->count();

        return [
            Group::make([
                Stat::make('Total Project / Program Kerja', $totalProjects)
                    ->color('primary')
                    ->description('Project yang terdaftar & ter-filter hak akses')
                    ->descriptionIcon('heroicon-m-briefcase')
                    ->url('/admin/program-kerjas'),

                Stat::make('Total Event / Tanggal Pelaksanaan', $totalEvents)
                    ->color('success')
                    ->description('Tanggal Pelaksanaan yang terdaftar & ter-filter hak akses')
                    ->descriptionIcon('heroicon-m-calendar-days')
                    ->url('/admin/tanggal-pelaksanaan-kegiatans'),
            ])->columns(2)->columnSpanFull(),
        ];
    }
}
