<?php

namespace App\Filament\Pages\DashboardMonitoring\Widgets;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Enums\StatusFrekuensi;
use App\Utils\QueryUtils;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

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

    protected function getOptions(): array
    {
        // 1. Dapatkan daftar event yang sudah divalidasi oleh Access Control
        $eventQuery = TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja']);

        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $events = $eventQuery->get();

        $eventNames = [];
        $progressData = [];

        foreach ($events as $event) {
            $eventNames[] = $event->nama_kegiatan ?? 'Belum diisi';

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

            $frekuensi = $event->frekuensi;
            $isRepresentativeOnly = in_array($frekuensi, [
                StatusFrekuensi::Sekali,
                StatusFrekuensi::Harian,
                StatusFrekuensi::Mingguan,
                StatusFrekuensi::BiWeekly,
            ]);

            if ($isRepresentativeOnly) {
                // AMBIL baris pertama (jadwal paling awal) sebagai perwakilan
                $freq = $event->tanggalFrekuensiPelaksanaanProject()
                    ->orderBy('tanggal_mulai', 'asc')
                    ->first();

                if ($freq) {
                    // Skor Perencanaan
                    if ($freq->status_perencanaan === StatusPerencanaan::APPROVED) {
                        $perencanaanScore = 20;
                    } elseif ($freq->status_perencanaan === StatusPerencanaan::SUBMITTED) {
                        $perencanaanScore = 10;
                    }

                    // Skor Persiapan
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
                }
            } else {
                // Untuk frekuensi periodik lainnya (Bulanan, Bulan2, Kuartal), kita rata-rata dari semua frekuensi
                $frequencies = $event->tanggalFrekuensiPelaksanaanProject;
                if ($frequencies->isNotEmpty()) {
                    $totalFrequencies = $frequencies->count();
                    
                    $totalPerencanaan = 0;
                    $totalPersiapan = 0;

                    foreach ($frequencies as $freq) {
                        // Skor Perencanaan per frekuensi
                        if ($freq->status_perencanaan === StatusPerencanaan::APPROVED) {
                            $totalPerencanaan += 20;
                        } elseif ($freq->status_perencanaan === StatusPerencanaan::SUBMITTED) {
                            $totalPerencanaan += 10;
                        }

                        // Skor Persiapan per frekuensi
                        if ($freq->status_persiapan !== null) {
                            $totalPersiapan += 20;
                        } else {
                            $linimasa = $freq->linimasaProgramKerja
                                ->where('input_phase', 'Preparation');
                            
                            if ($linimasa->isNotEmpty()) {
                                $totalTasks = $linimasa->count();
                                $completedTasks = $linimasa->where('status', 1)->count();
                                $totalPersiapan += ($completedTasks / $totalTasks) * 20;
                            }
                        }
                    }

                    $perencanaanScore = $totalPerencanaan / $totalFrequencies;
                    $persiapanScore = $totalPersiapan / $totalFrequencies;
                }
            }

            // Fase masa depan (Akan menyusul)
            $pelaksanaanScore = 0;
            $evaluasiScore = 0;
            $submitLaporanScore = 0;

            // Total Progress
            $totalProgress = $desainScore + $perencanaanScore + $persiapanScore + $pelaksanaanScore + $evaluasiScore + $submitLaporanScore;

            $progressData[] = round($totalProgress, 1);
        }

        // Palette custom: modern blue theme
        $primaryColor = '#3b82f6';

        // Tentukan tinggi chart yang dinamis agar bar chart tidak sempit jika banyak event
        $chartHeight = max(350, count($events) * 60);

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
                    'barHeight' => '55%',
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
                y: {
                    formatter: function (val) {
                        return val + '%';
                    }
                }
            }
        }
        JS);
    }
}
