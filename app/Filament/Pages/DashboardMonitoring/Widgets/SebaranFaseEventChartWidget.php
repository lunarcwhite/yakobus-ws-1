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

class SebaranFaseEventChartWidget extends ApexChartWidget
{
    use HasPageShield;

    public static function canView(): bool
    {
        return Auth::user()->hasRole('KEPALA_UNIT');
    }

    protected static ?string $chartId = 'sebaranFaseEventChartWidget';

    protected static ?string $heading = 'Sebaran Fase Event';

    protected static ?string $subheading = 'Distribusi jumlah event aktif berdasarkan fase pelaksanaan saat ini';

    protected static ?int $sort = 3;

    protected string|int|array $columnSpan = 'full';

    protected function getOptions(): array
    {
        // 1. Dapatkan daftar event dengan Access Control
        $eventQuery = TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja']);

        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $events = $eventQuery->get();

        $phasesCount = [
            'Desain' => 0,
            'Perencanaan' => 0,
            'Persiapan' => 0,
            'Pelaksanaan' => 0,
            'Evaluasi' => 0,
        ];

        foreach ($events as $event) {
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
            $isRepresentativeOnly = StatusFrekuensi::isSingleTanggalValue($frekuensi);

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

            // Tentukan fase saat ini untuk event ini
            if ($desainScore < 10) {
                $currentPhase = 'Desain';
            } elseif ($perencanaanScore < 20) {
                $currentPhase = 'Perencanaan';
            } elseif ($persiapanScore < 20) {
                $currentPhase = 'Persiapan';
            } else {
                // Persiapan selesai -> Pelaksanaan atau Evaluasi
                $maxEndDate = null;
                if ($isRepresentativeOnly) {
                    $maxEndDate = $event->tanggal_selesai_kegiatan;
                } else {
                    $maxEndDate = $event->tanggalFrekuensiPelaksanaanProject()
                        ->max('tanggal_selesai');
                }

                if ($maxEndDate) {
                    $maxEndCarbon = \Carbon\Carbon::parse($maxEndDate)->endOfDay();
                    if (\Carbon\Carbon::now()->isAfter($maxEndCarbon)) {
                        $currentPhase = 'Evaluasi';
                    } else {
                        $currentPhase = 'Pelaksanaan';
                    }
                } else {
                    $currentPhase = 'Pelaksanaan';
                }
            }

            $phasesCount[$currentPhase]++;
        }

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
