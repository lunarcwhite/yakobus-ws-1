<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Enums\StatusFrekuensi;
use App\Utils\Database\QueryUtils;
use App\Utils\Cache\CacheStd;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Carbon\Carbon;

use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ProgresEventChartWidget extends ApexChartWidget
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
        return Auth::user()->hasRole(['PIC', 'PIC_EVENT']);
    }

    protected static ?string $chartId = 'progresEventChartWidget';

    protected static ?string $heading = 'Progres vs. Event';

    protected static ?string $subheading = 'Status progres pelaksanaan dari setiap event berdasarkan fase (Design, Planning, Persiapan)';

    protected static ?int $sort = 2;

    protected string|int|array $columnSpan = 'full';

    protected function getOptions(): array
    {
        $currentFilter = $this->filters['event_filter'] ?? 'recent_10';
        $statusSelesai = $this->filters['status_selesai'] ?? 'all';
        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize($this->filters['id_organization'] ?? null);
        $orgCacheSuffix = \App\Utils\Monitoring\MonitoringOrgFilter::cacheSuffix($this->filters['id_organization'] ?? null);
        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $cacheKey = CacheStd::key('progress_chart', auth()->id(), $orgCacheSuffix, $currentFilter, $statusSelesai, $this->filters['fase_filter'] ?? 'all', $tahunPelajaran ?? 'all');
        [$eventNames, $progressData] = CacheStd::remember($cacheKey, function () use ($currentFilter, $statusSelesai, $orgIds, $tahunPelajaran) {
            // 1. Dapatkan daftar event yang sudah divalidasi oleh Access Control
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
            $eventIds = $eventQuery->pluck('id');

            // 2. Dapatkan frekuensi pelaksanaan untuk event-event tersebut
            $frequenciesQuery = TanggalFrekuensiPelaksanaanProject::query();
            if ($tahunPelajaran) {
                $frequenciesQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            }
            $frequenciesQuery
                ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
                ->with(['tanggalPelaksanaanKegiatan.programKerja', 'tanggalPelaksanaanKegiatan.employee', 'employee', 'linimasaProgramKerja'])
                ->where(function ($q) {
                    $q->whereHas('tanggalPelaksanaanKegiatan', function ($sq) {
                        $sq->whereIn('frekuensi', [
                            StatusFrekuensi::Bulanan,
                            StatusFrekuensi::Bulan2,
                            StatusFrekuensi::Kuartal,
                        ]);
                    })
                        ->orWhere(function ($sq) {
                            $sq->where(function ($ssq) {
                                $ssq->whereHas('tanggalPelaksanaanKegiatan', function ($sssq) {
                                    $sssq->whereNotIn('frekuensi', [
                                        StatusFrekuensi::Bulanan,
                                        StatusFrekuensi::Bulan2,
                                        StatusFrekuensi::Kuartal,
                                    ])->orWhereNull('frekuensi');
                                });
                            })
                                ->whereRaw('id = (
                            SELECT t2.id 
                            FROM tanggal_frekuensi_pelaksanaan_projects t2 
                            WHERE t2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
                            ORDER BY t2.tanggal_mulai ASC, t2.id ASC
                            LIMIT 1
                        )');
                        });
                })
                ->orderBy('tanggal_mulai', 'asc');

            if ($statusSelesai === 'belum_selesai' || $currentFilter === 'incomplete') {
                $frequenciesQuery->whereNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
            } elseif ($statusSelesai === 'selesai' || $currentFilter === 'completed') {
                $frequenciesQuery->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
            }

            if ($currentFilter === 'recent_10') {
                $frequenciesQuery->limit(10);
            } elseif ($currentFilter === 'recent_20') {
                $frequenciesQuery->limit(20);
            }

            $frequencies = $frequenciesQuery->get();

            $eventNames = [];
            $progressData = [];

            foreach ($frequencies as $freq) {
                $event = $freq->tanggalPelaksanaanKegiatan;
                if (!$event) {
                    continue;
                }

                $scores = \App\Utils\Event\EventProgressCalculator::calculateFrequencyScores($freq);
                $totalProgress = $scores['total'];

                $currentPhase = \App\Utils\Event\EventProgressCalculator::getFaseBerjalan($freq);
                $selectedPhase = $this->filters['fase_filter'] ?? null;
                if ($selectedPhase && $currentPhase !== $selectedPhase) {
                    continue;
                }

                // Tentukan label yang jelas (untuk multi-tanggal, lampirkan tanggal pelaksanaan agar unik dan informatif)
                $frekuensi = $event->frekuensi;
                if (StatusFrekuensi::isMultiTanggalValue($frekuensi)) {
                    $name = ($event->nama_kegiatan ?? 'Belum diisi') . ($freq->nama_sub_kegiatan ? ' (' . $freq->nama_sub_kegiatan . ')' : '') . ' - ' . ($freq->tanggal_mulai ? Carbon::parse($freq->tanggal_mulai)->translatedFormat('d M Y') : '?');
                } else {
                    $name = $event->nama_kegiatan ?? 'Belum diisi';
                }

                $eventNames[] = $name;

                $progressData[] = [
                    'x' => $name,
                    'y' => $totalProgress,
                    'desain' => $scores['desain'],
                    'perencanaan' => $scores['perencanaan'],
                    'persiapan' => $scores['persiapan'],
                    'pelaksanaan' => $scores['pelaksanaan'],
                    'evaluasi' => $scores['evaluasi'],
                    'laporan' => $scores['laporan'],
                ];
            }

            return [$eventNames, $progressData];
        });

        // Palette custom: modern blue theme
        $primaryColor = '#3b82f6';

        // Tentukan tinggi chart yang dinamis agar bar chart tidak sempit jika banyak event
        $chartHeight = max(300, count($progressData) * 38);

        return [
            'chart' => [
                'type' => 'bar',
                'height' => $chartHeight,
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
                    'horizontal' => true,
                    'borderRadius' => 6,
                    'borderRadiusApplication' => 'end',
                    'barHeight' => '70%',
                    'dataLabels' => [
                        'position' => 'center',
                    ],
                ],
            ],
            'colors' => [$primaryColor],
            'series' => [
                [
                    'name' => 'Progres',
                    'data' => $progressData,
                ],
            ],
            'xaxis' => [
                'categories' => $eventNames,
                'min' => 0,
                'max' => 100,
                'labels' => [
                    'style' => [
                        'fontSize' => '12px',
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontSize' => '12px',
                        'fontWeight' => 600,
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
                'xaxis' => ['lines' => ['show' => true]],
                'yaxis' => ['lines' => ['show' => false]],
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            xaxis: {
                labels: {
                    formatter: function (val) {
                        return val + '%';
                    }
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    return val + '%';
                },
                style: {
                    colors: ['#fff'],
                    fontSize: '12px',
                    fontWeight: 700,
                }
            },
            tooltip: {
                custom: function({ series, seriesIndex, dataPointIndex, w }) {
                    var data = w.globals.initialSeries[seriesIndex].data[dataPointIndex];
                    var eventName = w.globals.labels[dataPointIndex] || '';
                    
                    var total = 0;
                    var ds = 0;
                    var pr = 0;
                    var ps = 0;
                    var pl = 0;
                    var ev = 0;
                    var lp = 0;

                    if (typeof data === 'object' && data !== null) {
                        total = data.y || 0;
                        ds = data.desain || 0;
                        pr = data.perencanaan || 0;
                        ps = data.persiapan || 0;
                        pl = data.pelaksanaan || 0;
                        ev = data.evaluasi || 0;
                        lp = data.laporan || 0;
                    } else {
                        total = data || 0;
                    }

                    var isDark = document.querySelector('html').classList.contains('dark');
                    var bgDs = ds >= 10 ? '#10b981' : (ds > 0 ? '#f59e0b' : (isDark ? '#475569' : '#cbd5e1'));
                    var bgPr = pr >= 20 ? '#10b981' : (pr > 0 ? '#f59e0b' : (isDark ? '#475569' : '#cbd5e1'));
                    var bgPs = ps >= 20 ? '#10b981' : (ps > 0 ? '#f59e0b' : (isDark ? '#475569' : '#cbd5e1'));
                    var bgPl = pl >= 20 ? '#10b981' : (pl > 0 ? '#f59e0b' : (isDark ? '#475569' : '#cbd5e1'));
                    var bgEv = (ev + lp) >= 30 ? '#10b981' : ((ev + lp) > 0 ? '#f59e0b' : (isDark ? '#475569' : '#cbd5e1'));

                    var bgColor = isDark ? '#1e293b' : '#ffffff';
                    var textColor = isDark ? '#f1f5f9' : '#1e293b';
                    var labelColor = isDark ? '#cbd5e1' : '#475569';
                    var valueColor = isDark ? '#f8fafc' : '#0f172a';
                    var borderColor = isDark ? '#334155' : '#f1f5f9';
                    var headerBg = isDark ? 'linear-gradient(135deg, #1d4ed8, #3730a3)' : 'linear-gradient(135deg, #2563eb, #4f46e5)';

                    return `
                    <div style='background-color: ${bgColor}; color: ${textColor}; border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid ${borderColor}; overflow: hidden; min-width: 260px; font-family: system-ui, -apple-system, sans-serif; transition: all 0.2s ease;'>
                        <div style='background: ${headerBg}; padding: 12px 16px; color: #ffffff;'>
                            <span style='font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: rgba(255, 255, 255, 0.8); display: block;'>Rincian Progres Event</span>
                            <div style='font-size: 14px; font-weight: 800; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 240px; color: #ffffff;' title='${eventName}'>${eventName}</div>
                            <div style='display: flex; align-items: center; justify-content: space-between; margin-top: 8px; padding-top: 6px; border-top: 1px solid rgba(255, 255, 255, 0.15);'>
                                <span style='font-size: 12px; color: rgba(255, 255, 255, 0.9); font-weight: 500;'>Total Progres</span>
                                <span style='font-size: 18px; font-weight: 900; color: #facc15;'>${total}%</span>
                            </div>
                        </div>
                        <div style='padding: 16px; display: flex; flex-direction: column; gap: 10px;'>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: ${bgDs};'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Design</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${ds}% <span style='color: #94a3b8; font-weight: 400;'>/ 10%</span></span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: ${bgPr};'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Planning</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${pr}% <span style='color: #94a3b8; font-weight: 400;'>/ 20%</span></span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: ${bgPs};'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Persiapan</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${ps}% <span style='color: #94a3b8; font-weight: 400;'>/ 20%</span></span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: ${bgPl};'></span>
                                     <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Implementation</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${pl}% <span style='color: #94a3b8; font-weight: 400;'>/ 20%</span></span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: ${bgEv};'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Reporting</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${ev + lp}% <span style='color: #94a3b8; font-weight: 400;'>/ 30%</span></span>
                            </div>
                        </div>
                    </div>`;
                }
            }
        }
        JS);
    }

    protected function getFooter(): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString("
            <style>
                /* Prevent ApexCharts default styling wrapper from wrapping our custom tooltip with a white border/shadow */
                #progresEventChartWidget .apexcharts-tooltip {
                    background: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                }
            </style>
        ");
    }
}
