<?php

namespace App\Filament\Pages\DashboardMonitoring;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Enums\StatusFrekuensi;
use App\Utils\QueryUtils;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Carbon\Carbon;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DashboardMonitoring extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static ?string $navigationLabel = 'Dashboard Monitoring';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Dashboard Monitoring';

    protected string $view = 'filament.pages.dashboard-monitoring.dashboard-monitoring';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartLine;

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Pages\DashboardMonitoring\Widgets\DashboardMonitoringStatsOverview::class,
            \App\Filament\Pages\DashboardMonitoring\Widgets\ProgresEventChartWidget::class,
            \App\Filament\Pages\DashboardMonitoring\Widgets\SebaranFaseEventChartWidget::class,
        ];
    }

    public function getFaseBerjalan(TanggalPelaksanaanKegiatan $record): string
    {
        // 1. Fase 1: Desain (Maksimal 10%)
        $desainScore = 0;
        $programKerja = $record->programKerja;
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

        // 2. Fase 2 & Fase 3: Perencanaan (20%) & Persiapan (20%)
        $perencanaanScore = 0;
        $persiapanScore = 0;

        $frekuensi = $record->frekuensi;
        $isRepresentativeOnly = StatusFrekuensi::isSingleTanggalValue($frekuensi);

        if ($isRepresentativeOnly) {
            $freq = $record->tanggalFrekuensiPelaksanaanProject()
                ->orderBy('tanggal_mulai', 'asc')
                ->first();

            if ($freq) {
                if ($freq->status_perencanaan === StatusPerencanaan::APPROVED) {
                    $perencanaanScore = 20;
                } elseif ($freq->status_perencanaan === StatusPerencanaan::SUBMITTED) {
                    $perencanaanScore = 10;
                }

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
            $frequencies = $record->tanggalFrekuensiPelaksanaanProject;
            if ($frequencies->isNotEmpty()) {
                $totalFrequencies = $frequencies->count();
                $totalPerencanaan = 0;
                $totalPersiapan = 0;

                foreach ($frequencies as $freq) {
                    if ($freq->status_perencanaan === StatusPerencanaan::APPROVED) {
                        $totalPerencanaan += 20;
                    } elseif ($freq->status_perencanaan === StatusPerencanaan::SUBMITTED) {
                        $totalPerencanaan += 10;
                    }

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

        // Tentukan fase saat ini
        if ($desainScore < 10) {
            return 'Desain';
        } elseif ($perencanaanScore < 20) {
            return 'Perencanaan';
        } elseif ($persiapanScore < 20) {
            return 'Persiapan';
        } else {
            $maxEndDate = null;
            if ($isRepresentativeOnly) {
                $maxEndDate = $record->tanggal_selesai_kegiatan;
            } else {
                $maxEndDate = $record->tanggalFrekuensiPelaksanaanProject()
                    ->max('tanggal_selesai');
            }

            if ($maxEndDate) {
                $maxEndCarbon = Carbon::parse($maxEndDate)->endOfDay();
                if (Carbon::now()->isAfter($maxEndCarbon)) {
                    return 'Evaluasi';
                } else {
                    return 'Pelaksanaan';
                }
            } else {
                return 'Pelaksanaan';
            }
        }
    }

    public function table(Table $table): Table
    {
        $eventQuery = TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja', 'employee', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja'])
            ->orderBy('tanggal_mulai_kegiatan', 'asc');

        QueryUtils::applyAccessControl($eventQuery, 'programKerja');

        return $table
            ->query($eventQuery)
            ->columns([
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->wrap()
                    ->weight('semibold'),
                TextColumn::make('nama_kegiatan')
                    ->label('Event')
                    ->wrap()
                    ->weight('medium'),
                TextColumn::make('employee.nama')
                    ->label('PIC Event')
                    ->placeholder('-'),
                TextColumn::make('fase_berjalan')
                    ->label('Fase Berjalan')
                    ->getStateUsing(fn(TanggalPelaksanaanKegiatan $record) => $this->getFaseBerjalan($record))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Desain' => 'gray',
                        'Perencanaan' => 'warning',
                        'Persiapan' => 'info',
                        'Pelaksanaan' => 'success',
                        'Evaluasi' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('kegiatan_belum_berjalan')
                    ->label('Kegiatan Belum Berjalan')
                    ->wrap()
                    ->html()
                    ->getStateUsing(function (TanggalPelaksanaanKegiatan $record) {
                        $unfinished = [];
                        foreach ($record->tanggalFrekuensiPelaksanaanProject as $freq) {
                            $tasks = $freq->linimasaProgramKerja()
                                ->where(function ($query) {
                                    $query->where('status', '!=', 1)
                                        ->orWhereNull('status');
                                })
                                ->pluck('kegiatan')
                                ->toArray();
                            $unfinished = array_merge($unfinished, $tasks);
                        }
                        $unfinished = array_unique($unfinished);

                        if (empty($unfinished)) {
                            return '<span class="text-gray-400 dark:text-gray-500">-</span>';
                        }

                        $list = array_map(fn($task) => '<li>' . e($task) . '</li>', $unfinished);
                        return '<ul class="list-disc list-inside space-y-1 text-sm text-gray-600 dark:text-gray-400">' . implode('', $list) . '</ul>';
                    }),
                TextColumn::make('tanggal_mulai_kegiatan')
                    ->label('Tanggal Mulai Pelaksanaan')
                    ->getStateUsing(fn(TanggalPelaksanaanKegiatan $record) => $record->tanggal_mulai_kegiatan
                        ? Carbon::parse($record->tanggal_mulai_kegiatan)->translatedFormat('d F Y')
                        : '-'),
                TextColumn::make('status_event')
                    ->label('Status Event')
                    ->badge()
                    ->getStateUsing(function (TanggalPelaksanaanKegiatan $record) {
                        $today = Carbon::today();
                        $planningTasks = $record->linimasaProgramKerja()
                            ->where('input_phase', 'Planning')
                            ->get();

                        if ($planningTasks->isEmpty()) {
                            return 'Not Started';
                        }

                        $hasOverdue = false;
                        $allNotStarted = true;

                        foreach ($planningTasks as $task) {
                            $isCompleted = (int)$task->status === 1 || !empty($task->aktual_selesai);
                            $rencanaMulai = $task->rencana_mulai ? Carbon::parse($task->rencana_mulai)->startOfDay() : null;
                            $rencanaSelesai = $task->rencana_selesai ? Carbon::parse($task->rencana_selesai)->endOfDay() : null;

                            if (!$isCompleted) {
                                if ($rencanaSelesai && $rencanaSelesai->isBefore($today)) {
                                    $hasOverdue = true;
                                }
                                if ($rencanaMulai && $rencanaMulai->isBefore($today)) {
                                    $allNotStarted = false;
                                }
                            } else {
                                $allNotStarted = false;
                            }
                        }

                        if ($hasOverdue) {
                            return 'Overdue';
                        } elseif ($allNotStarted) {
                            return 'Not Started';
                        } else {
                            return 'On time';
                        }
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'Overdue' => 'danger',
                        'Not Started' => 'gray',
                        'On time' => 'success',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label(
                        fn(TanggalPelaksanaanKegiatan $record): string =>
                        in_array($this->getFaseBerjalan($record), ['Desain', 'Perencanaan']) ? 'Lihat Perencanaan' : 'Lihat Persiapan'
                    )
                    ->icon('heroicon-m-eye')
                    ->color('primary')
                    ->url(function (TanggalPelaksanaanKegiatan $record): ?string {
                        $fase = $this->getFaseBerjalan($record);
                        if (in_array($fase, ['Desain', 'Perencanaan'])) {
                            return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id]);
                        } else {
                            $freq = $record->tanggalFrekuensiPelaksanaanProject()->orderBy('tanggal_mulai', 'asc')->first();
                            if ($freq) {
                                return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-persiapan', ['record' => $freq->id]);
                            }
                        }
                        return null;
                    })
            ]);
    }
}
