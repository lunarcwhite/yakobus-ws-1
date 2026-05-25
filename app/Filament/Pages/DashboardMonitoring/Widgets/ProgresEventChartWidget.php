<?php

namespace App\Filament\Pages\DashboardMonitoring\Widgets;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Enums\StatusFrekuensi;
use App\Utils\QueryUtils;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Carbon\Carbon;

class ProgresEventChartWidget extends ApexChartWidget
{
    use HasPageShield;

    public static function canView(): bool
    {
        return Auth::user()->hasRole(['PIC', 'PIC_EVENT']);
    }

    protected static ?string $chartId = 'progresEventChartWidget';

    protected static ?string $heading = 'Progres vs. Event';

    protected static ?string $subheading = 'Status progres pelaksanaan dari setiap event berdasarkan fase (Desain, Perencanaan, Persiapan)';

    protected static ?int $sort = 2;

    protected string|int|array $columnSpan = 'full';

    public ?string $filter = 'recent_10';

    public function mount(): void
    {
        $this->filter = 'recent_10';
        parent::mount();
    }

    protected function getFilters(): ?array
    {
        return [
            'recent_10' => '10 Event Terkini',
            'recent_20' => '20 Event Terkini',
            'all' => 'Semua Event',
            'incomplete' => 'Belum Selesai (< 100%)',
            'completed' => 'Selesai (100%)',
        ];
    }

    protected function getOptions(): array
    {
        $currentFilter = $this->filter ?: 'recent_10';

        // 1. Dapatkan daftar event yang sudah divalidasi oleh Access Control
        $eventQuery = TanggalPelaksanaanKegiatan::query();
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $eventIds = $eventQuery->pluck('id');

        // 2. Dapatkan frekuensi pelaksanaan untuk event-event tersebut
        $frequenciesQuery = TanggalFrekuensiPelaksanaanProject::query()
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

            // --- PERHITUNGAN PROGRES TIAP FASE ---

            // Fase 1: Desain (Maksimal 10%)
            $desainScore = 0;
            $programKerja = $event->programKerja;
            if ($programKerja) {
                if ($programKerja->status_approval === StatusApproval::DIAPPROVE_PLH) {
                    $desainScore = 10;
                } elseif ($programKerja->status_approval === StatusApproval::DIAJUKAN_KE_PLH) {
                    $desainScore = 8;
                } elseif ($programKerja->status_approval === StatusApproval::DIAPPROVE_KEPALA_UNIT) {
                    $desainScore = 6;
                } elseif ($programKerja->status_approval === StatusApproval::DIAJUKAN) {
                    $desainScore = 4;
                }
            }

            // Fase 2 & Fase 3: Perencanaan (20%) & Persiapan (20%)
            $perencanaanScore = 0;
            $persiapanScore = 0;

            // Skor Perencanaan per frekuensi
            if ($freq->status_perencanaan === StatusPerencanaan::APPROVED) {
                $perencanaanScore = 20;
            } elseif ($freq->status_perencanaan === StatusPerencanaan::SUBMITTED) {
                $perencanaanScore = 10;
            }

            // Skor Persiapan per frekuensi
            if ($freq->status_persiapan !== null) {
                $persiapanScore = 20;
            } else {
                $linimasa = $freq->linimasaProgramKerja
                    ->where('input_phase', 'Preparation');

                if ($linimasa->isNotEmpty()) {
                    $totalTasks = $linimasa->count();
                    $completedTasks = $linimasa->where('status', 1)->count();
                    $persiapanScore = ($completedTasks / $totalTasks) * 20;
                }
            }

            // Fase masa depan (Akan menyusul)
            $pelaksanaanScore = 0;
            $evaluasiScore = 0;
            $submitLaporanScore = 0;

            // Total Progress
            $totalProgress = $desainScore + $perencanaanScore + $persiapanScore + $pelaksanaanScore + $evaluasiScore + $submitLaporanScore;
            $totalProgress = round($totalProgress, 1);

            // Filter berdasarkan status progres di PHP
            if ($currentFilter === 'incomplete' && $totalProgress >= 100) {
                continue;
            }
            if ($currentFilter === 'completed' && $totalProgress < 100) {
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
                'desain' => round($desainScore, 1),
                'perencanaan' => round($perencanaanScore, 1),
                'persiapan' => round($persiapanScore, 1),
                'pelaksanaan' => round($pelaksanaanScore, 1),
                'evaluasi' => round($evaluasiScore, 1),
                'laporan' => round($submitLaporanScore, 1),
            ];
        }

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
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Desain</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${ds}% <span style='color: #94a3b8; font-weight: 400;'>/ 10%</span></span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: ${bgPr};'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Perencanaan</span>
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
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Pelaksanaan</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${pl}% <span style='color: #94a3b8; font-weight: 400;'>/ 20%</span></span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: ${bgEv};'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Evaluasi & Laporan</span>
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
