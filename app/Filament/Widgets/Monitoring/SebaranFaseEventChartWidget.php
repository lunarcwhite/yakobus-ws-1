<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\Cache\CacheStd;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

use Filament\Widgets\Concerns\InteractsWithPageFilters;

class SebaranFaseEventChartWidget extends ApexChartWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    public function rendering(): void
    {
        $this->updateOptions();
    }

    public function updatedPageFilters(): void
    {
        $this->updateOptions();
    }

    public static function canView(): bool
    {
        return !Auth::user()->hasRole(['PIC', 'PIC_EVENT']);
    }

    protected static ?string $chartId = 'sebaranFaseEventChartWidget';

    protected static ?string $heading = 'Sebaran Fase Event';

    protected static ?string $subheading = 'Distribusi jumlah event aktif berdasarkan fase pelaksanaan saat ini';

    protected static ?int $sort = 3;

    protected string|int|array $columnSpan = 'full';

    protected function getOptions(): array
    {
        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize($this->filters['id_organization'] ?? null);
        $orgCacheSuffix = \App\Utils\Monitoring\MonitoringOrgFilter::cacheSuffix($this->filters['id_organization'] ?? null);
        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;
        $statusSelesai = $this->filters['status_selesai'] ?? 'all';

        $cacheKey = CacheStd::key('sebaran_fase', auth()->id(), $orgCacheSuffix, $tahunPelajaran ?? 'all', $statusSelesai);
        $phasesCount = CacheStd::remember($cacheKey, function () use ($orgIds, $tahunPelajaran, $statusSelesai) {
            // 1. Dapatkan daftar event dengan Access Control
            $eventQuery = TanggalPelaksanaanKegiatan::query()
                ->with(['programKerja', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja']);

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

            if ($statusSelesai === 'belum_selesai') {
                $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNull('lpj_submitted_at'));
            } elseif ($statusSelesai === 'selesai') {
                $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNotNull('lpj_submitted_at'));
            }

            $events = $eventQuery->get();

            $phasesCount = [
                'Desain' => 0,
                'Perencanaan' => 0,
                'Persiapan' => 0,
                'Pelaksanaan' => 0,
                'Evaluasi' => 0,
            ];

            foreach ($events as $event) {
                $scores = \App\Utils\Event\EventProgressCalculator::calculateEventScores($event);
                $currentPhase = $scores['fase_berjalan'];
                $phasesCount[$currentPhase]++;
            }

            return $phasesCount;
        });

        // Palette custom: modern blue theme
        $primaryColor = '#3b82f6';

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 380,
                'toolbar' => ['show' => false],
                'fontFamily' => 'inherit',
                'animations' => [
                    'enabled' => true,
                    'easing' => 'easeinout',
                    'speed' => 800,
                ],
            ],
            'plotOptions' => [
                'bar' => [
                    'horizontal' => false,
                    'borderRadius' => 6,
                    'borderRadiusApplication' => 'end',
                    'columnWidth' => '45%',
                    'dataLabels' => [
                        'position' => 'top',
                    ],
                ],
            ],
            'colors' => [$primaryColor],
            'series' => [
                [
                    'name' => 'Jumlah Event',
                    'data' => array_values($phasesCount),
                ],
            ],
            'xaxis' => [
                'categories' => array_keys($phasesCount),
                'labels' => [
                    'style' => [
                        'fontSize' => '12px',
                        'fontWeight' => 600,
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontSize' => '12px',
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
                'xaxis' => ['lines' => ['show' => false]],
                'yaxis' => ['lines' => ['show' => true]],
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            dataLabels: {
                enabled: true,
                offsetY: -25,
                style: {
                    colors: ['#3b82f6'],
                    fontSize: '13px',
                    fontWeight: 700,
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val + ' Event';
                    }
                }
            }
        }
        JS);
    }
}
