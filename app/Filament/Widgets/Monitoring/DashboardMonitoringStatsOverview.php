<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\ProgramKerja\ProgramKerjaStat;
use App\Utils\Cache\CacheStd;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Schemas\Components\Group;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class DashboardMonitoringStatsOverview extends BaseWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    protected ?string $pollingInterval = null;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    protected function getStats(): array
    {
        $orgId = $this->filters['id_organization'] ?? null;

        $cacheKey = CacheStd::key('monitoring_stats', auth()->id(), $orgId ?? 'all');
        [$totalProjects, $totalEvents] = CacheStd::remember($cacheKey, function () use ($orgId) {
            // 1. Total Project / Program Kerja dengan Access Control
            $projectQuery = ProgramKerjaStat::getProgramKerjaStats();
            if ($orgId) {
                $projectQuery->where('id_organization', $orgId);
            }
            $totalProjects = $projectQuery->count();

            // 2. Total Event / Tanggal Pelaksanaan dengan Access Control (menggunakan relasi programKerja)
            $eventQuery = TanggalPelaksanaanKegiatan::query();
            QueryUtils::applyAccessControl($eventQuery, 'programKerja');
            if ($orgId) {
                $eventQuery->whereHas('programKerja', function ($q) use ($orgId) {
                    $q->where('id_organization', $orgId);
                });
            }
            $totalEvents = $eventQuery->count();

            return [$totalProjects, $totalEvents];
        });

        return [
            Group::make([
                Stat::make('Total Project', $totalProjects)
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
