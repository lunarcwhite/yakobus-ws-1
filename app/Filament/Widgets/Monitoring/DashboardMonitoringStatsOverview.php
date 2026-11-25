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
        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize($this->filters['id_organization'] ?? null);
        $orgCacheSuffix = \App\Utils\Monitoring\MonitoringOrgFilter::cacheSuffix($this->filters['id_organization'] ?? null);
        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $cacheKey = CacheStd::key('monitoring_stats', auth()->id(), $orgCacheSuffix, $tahunPelajaran ?? 'all');
        [$totalProjects, $totalEvents] = CacheStd::remember($cacheKey, function () use ($orgIds, $tahunPelajaran) {
            // 1. Total Project / Program Kerja dengan Access Control
            $projectQuery = ProgramKerjaStat::getProgramKerjaStats(['tahun_pelajaran' => $tahunPelajaran]);
            if ($orgIds !== null) {
                $projectQuery->whereIn('id_organization', $orgIds);
            }
            $totalProjects = $projectQuery->count();

            // 2. Total Event / Tanggal Pelaksanaan dengan Access Control (menggunakan relasi programKerja)
            $eventQuery = TanggalPelaksanaanKegiatan::query();
            if ($tahunPelajaran) {
                $eventQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                        $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                          ->where('id_tahun_pelajaran', $tahunPelajaran);
                    });
            }
            QueryUtils::applyAccessControl($eventQuery, 'programKerja');
            if ($orgIds !== null) {
                $eventQuery->whereHas('programKerja', fn($q) => $q->whereIn('id_organization', $orgIds));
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
