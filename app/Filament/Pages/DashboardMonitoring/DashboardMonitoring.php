<?php

namespace App\Filament\Pages\DashboardMonitoring;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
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
use App\Models\PanitiaEventFrekuensi;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;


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

    public function getFaseBerjalan(TanggalFrekuensiPelaksanaanProject $record): string
    {
        // 1. Fase 1: Desain (Maksimal 10%)
        $desainScore = 0;
        $programKerja = $record->tanggalPelaksanaanKegiatan?->programKerja;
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

        // 2. Fase 2: Perencanaan (Maksimal 20%)
        $perencanaanScore = 0;
        if ($record->status_perencanaan === StatusPerencanaan::APPROVED) {
            $perencanaanScore = 20;
        } elseif ($record->status_perencanaan === StatusPerencanaan::SUBMITTED) {
            $perencanaanScore = 10;
        }

        // 3. Fase 3: Persiapan (Maksimal 20%)
        $persiapanScore = 0;
        if ($record->status_persiapan !== null) {
            $persiapanScore = 20;
        } else {
            $linimasa = $record->linimasaProgramKerja
                ->where('input_phase', 'Preparation');

            if ($linimasa->isNotEmpty()) {
                $totalTasks = $linimasa->count();
                $completedTasks = $linimasa->where('status', 1)->count();
                $persiapanScore = ($completedTasks / $totalTasks) * 20;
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
            $endDate = $record->tanggal_selesai;
            if ($endDate) {
                $endCarbon = Carbon::parse($endDate)->endOfDay();
                if (Carbon::now()->isAfter($endCarbon)) {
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
        $eventQuery = TanggalPelaksanaanKegiatan::query();
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $eventIds = $eventQuery->pluck('id');

        $freqQuery = TanggalFrekuensiPelaksanaanProject::query()
            ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja',
                'tanggalPelaksanaanKegiatan.employee',
                'linimasaProgramKerja'
            ])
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

        return $table
            ->query($freqQuery)
            ->description('Detail project dan event')
            ->columns([
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->wrap()
                    ->weight('semibold'),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->description(fn($record) => $record->nama_sub_kegiatan ?? null)
                    ->wrap()
                    ->weight('medium'),
                TextColumn::make('pic')
                    ->label(fn() => auth()->user()->hasRole('PIC') ? 'PIC Event' : 'PIC Project')
                    ->getStateUsing(function ($record) {
                        if (!auth()->user()->hasRole('PIC')) {
                            $programKerja = $record->tanggalPelaksanaanKegiatan?->programKerja ?? null;
                            if ($programKerja) {
                                return \App\Utils\ProgramKerjaPicPicker::getRaw($programKerja);
                            }
                        }

                        return $record->tanggalPelaksanaanKegiatan?->employee?->nama;
                    })
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('-'),
                TextColumn::make('fase_berjalan')
                    ->label('Fase Berjalan')
                    ->getStateUsing(fn(TanggalFrekuensiPelaksanaanProject $record) => $this->getFaseBerjalan($record))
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
                    ->label('Kegiatan Belum Selesai')
                    ->wrap()
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->getStateUsing(function (TanggalFrekuensiPelaksanaanProject $record) {
                        return $record->linimasaProgramKerja()
                            ->where(function ($query) {
                                $query->where('status', '!=', 1)
                                    ->orWhereNull('status');
                            })
                            ->pluck('kegiatan')
                            ->unique()
                            ->toArray();
                    }),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Pelaksanaan')
                    ->getStateUsing(function (TanggalFrekuensiPelaksanaanProject $record) {
                        $parentRecord = $record->tanggalPelaksanaanKegiatan;
                        if (!$parentRecord) return '-';
                        $frekuensi = $parentRecord->frekuensi;
                        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';

                        if (StatusFrekuensi::isSingleTanggalValue($frekuensi)) {
                            $relasiDates = $parentRecord->tanggalFrekuensiPelaksanaanProject;
                            $minDate = $relasiDates->min('tanggal_mulai');
                            $maxDate = $relasiDates->max('tanggal_selesai');

                            $textHari = '';
                            if ($frekuensi === StatusFrekuensi::BiWeekly && $parentRecord->biWeeklyDates) {
                                $textHari = " ({$parentRecord->biWeeklyDates->hari1}, {$parentRecord->biWeeklyDates->hari2})";
                            }

                            return $formatDate($minDate) . ' - ' . $formatDate($maxDate) . $textHari;
                        }

                        return $formatDate($record->tanggal_mulai) . ' - ' . $formatDate($record->tanggal_selesai);
                    }),
                TextColumn::make('status_event')
                    ->label('Status Event')
                    ->badge()
                    ->getStateUsing(function (TanggalFrekuensiPelaksanaanProject $record) {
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
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit/Divisi')
                    ->options(function () {
                        $currentUserId = auth()->id();
                        $currentEmployee = \App\Models\Employee::where('user_id', $currentUserId)->first();

                        if (!$currentEmployee) {
                            return [];
                        }

                        // Get organizations where user is involved in linimasa
                        return \App\Models\Organization::query()
                            ->whereHas('programKerja.tanggalPelaksanaanKegiatan', function ($q) use ($currentEmployee) {
                                $q->where('id_employee', $currentEmployee->id);
                            })
                            ->pluck('nama_organization', 'id')
                            ->toArray();
                    })
                    ->placeholder('Semua Unit/Divisi')
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            return $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function (Builder $q) use ($data) {
                                $q->where('id_organization', $data['value']);
                            });
                        }
                        return $query;
                    }),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label(
                        fn(TanggalFrekuensiPelaksanaanProject $record): string =>
                        in_array($this->getFaseBerjalan($record), ['Desain', 'Perencanaan']) ? 'Lihat Perencanaan' : 'Lihat Persiapan'
                    )
                    ->icon('heroicon-m-eye')
                    ->color('primary')
                    ->url(function (TanggalFrekuensiPelaksanaanProject $record): ?string {
                        $fase = $this->getFaseBerjalan($record);
                        if (in_array($fase, ['Desain', 'Perencanaan'])) {
                            return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $record->id]);
                        } else {
                            return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-persiapan', ['record' => $record->id]);
                        }
                    })
            ]);
    }
}
