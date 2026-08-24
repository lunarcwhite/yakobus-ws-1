<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Utils\Database\QueryUtils;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class MonitoringEventTableWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    protected string|int|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.custom-table-widget';

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->table = $this->table($this->makeTable());
        }

        return $this->table;
    }

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        if ($property === 'table') {
            return $this->getTable();
        }

        return parent::__get($property);
    }

    public function getFaseBerjalan(TanggalFrekuensiPelaksanaanProject $record): string
    {
        return \App\Utils\Event\EventProgressCalculator::getFaseBerjalan($record);
    }

    public function getStaticTasksForFase(TanggalFrekuensiPelaksanaanProject $record, string $fase): array
    {
        $programKerjaId = $record->tanggalPelaksanaanKegiatan?->id_program_kerja;
        $tasks = [];

        $dbPhase = match ($fase) {
            'Desain' => 'Design',
            'Perencanaan' => 'Planning',
            'Persiapan' => 'Preparation',
            'Pelaksanaan' => 'Implementation and Monitoring',
            'Evaluasi' => 'Reporting and Evaluation',
            default => null,
        };

        if ($dbPhase === 'Planning') {
            $tasks = [
                'Melengkapi data event (lokasi, output kunci, dll)',
                'Sinkronisasi budget event',
                'Membuat tujuan event',
                'Membuat daftar materi event',
                'Membuat daftar panitia',
                'Membuat daftar kebutuhan',
                'Membuat daftar rundown',
                'Membuat daftar SDM non panitia',
            ];
        } elseif ($dbPhase === 'Preparation') {
            $tasks = [
                'Membuat rincian daftar peserta',
                'Validasi daftar panitia',
                'Validasi daftar materi event',
                'Validasi daftar SDM non panitia',
                'Validasi daftar kebutuhan',
                'Validasi daftar rundown',
            ];
        }

        if ($programKerjaId && $dbPhase) {
            $keyActivities = \App\Models\AktivitasKunci::query()
                ->join('fase_program_kerja', 'aktivitas_kunci.id_fase_program_kerja', '=', 'fase_program_kerja.id')
                ->join('fase_aktifitas', 'fase_program_kerja.id_fase_aktifitas', '=', 'fase_aktifitas.id')
                ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
                ->where('fase_aktifitas.fase', $dbPhase)
                ->pluck('aktivitas_kunci')
                ->toArray();

            $tasks = array_merge($tasks, $keyActivities);
        }

        return array_values(array_unique($tasks));
    }


    public function table(Table $table): Table
    {
        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $eventQuery = TanggalPelaksanaanKegiatan::query();
        if ($tahunPelajaran) {
            $eventQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $tahunPelajaran);
                });
        }
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $eventIds = $eventQuery->pluck('id');

        $freqQuery = TanggalFrekuensiPelaksanaanProject::query();
        if ($tahunPelajaran) {
            $freqQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $freqQuery->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja',
                'tanggalPelaksanaanKegiatan.employee',
                'tanggalPelaksanaanKegiatan.approvalProposal',
                'linimasaProgramKerja',
                'approvalLpj',
                'pengajuanPencairanAnggaran'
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

        $orgId = $this->filters['id_organization'] ?? null;
        if ($orgId) {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($orgId) {
                $q->where('id_organization', $orgId);
            });
        }

        $monthFilter = $this->filters['month_filter'] ?? null;
        if ($monthFilter) {
            $freqQuery->where(function ($q) use ($monthFilter) {
                $q->whereMonth('tanggal_mulai', $monthFilter)
                    ->orWhereMonth('tanggal_selesai', $monthFilter);
            });
        }

        $eventFilter = $this->filters['event_filter'] ?? 'recent_10';
        if ($eventFilter === 'recent_10') {
            $freqQuery->limit(10);
        } elseif ($eventFilter === 'recent_20') {
            $freqQuery->limit(20);
        } elseif ($eventFilter === 'incomplete') {
            $freqQuery->where(function ($query) {
                $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                    $q->where('status_approval', '!=', StatusApproval::DIAPPROVE_PLH);
                })
                    ->orWhere('status_perencanaan', '!=', StatusPerencanaan::APPROVED)
                    ->orWhereNull('status_perencanaan')
                    ->orWhere(function ($q) {
                        $q->whereNull('status_persiapan')
                            ->whereHas('linimasaProgramKerja', function ($l) {
                                $l->where('input_phase', 'Preparation')
                                    ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                            });
                    });
            });
        } elseif ($eventFilter === 'completed') {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
                ->where('status_perencanaan', StatusPerencanaan::APPROVED)
                ->where(function ($query) {
                    $query->whereNotNull('status_persiapan')
                        ->orWhere(function ($q) {
                            $q->whereHas('linimasaProgramKerja', function ($l) {
                                $l->where('input_phase', 'Preparation');
                            })
                                ->whereDoesntHave('linimasaProgramKerja', function ($l) {
                                    $l->where('input_phase', 'Preparation')
                                        ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                                });
                        });
                });
        }

        $faseFilter = $this->filters['fase_filter'] ?? null;
        if ($faseFilter === 'Desain') {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', '!=', StatusApproval::DIAPPROVE_PLH);
            });
        } elseif ($faseFilter === 'Perencanaan') {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
                ->where(function ($q) {
                    $q->whereNull('status_perencanaan')
                        ->orWhere('status_perencanaan', '!=', StatusPerencanaan::APPROVED);
                });
        } elseif ($faseFilter === 'Persiapan') {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
                ->where('status_perencanaan', StatusPerencanaan::APPROVED)
                ->where(function ($q) {
                    $q->whereNull('status_persiapan')
                        ->whereHas('linimasaProgramKerja', function ($l) {
                            $l->where('input_phase', 'Preparation')
                                ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                        });
                });
        } elseif ($faseFilter === 'Pelaksanaan') {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
                ->where('status_perencanaan', StatusPerencanaan::APPROVED)
                ->where(function ($q) {
                    $q->whereNotNull('status_persiapan')
                        ->orWhereDoesntHave('linimasaProgramKerja', function ($l) {
                            $l->where('input_phase', 'Preparation')
                                ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                        });
                })
                ->where(function ($q) {
                    $q->whereNull('tanggal_selesai')
                        ->orWhere('tanggal_selesai', '>=', Carbon::today());
                });
        } elseif ($faseFilter === 'Evaluasi') {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
                ->where('status_perencanaan', StatusPerencanaan::APPROVED)
                ->where(function ($q) {
                    $q->whereNotNull('status_persiapan')
                        ->orWhereDoesntHave('linimasaProgramKerja', function ($l) {
                            $l->where('input_phase', 'Preparation')
                                ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                        });
                })
                ->whereNotNull('tanggal_selesai')
                ->where('tanggal_selesai', '<', Carbon::today());
        }

        return $table
            ->query($freqQuery)
            ->heading('Monitoring Event')
            ->description('Detail project dan event')
            ->columns([
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->wrap()
                    ->weight('semibold'),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->description(fn($record) => $record->nama_sub_kegiatan ?? null)
                    ->wrap()
                    ->weight('medium'),
                TextColumn::make('pic')
                    ->label(fn() => auth()->user()->hasRole('PIC') ? 'PIC Event' : 'PIC Project')
                    ->getStateUsing(function ($record) {
                        if (!auth()->user()->hasRole('PIC')) {
                            $programKerja = $record->tanggalPelaksanaanKegiatan?->programKerja ?? null;
                            if ($programKerja) {
                                return \App\Utils\Formater\ProgramKerjaPicPicker::getRaw($programKerja);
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
                    ->color(fn(string $state): string => \App\Utils\Event\EventProgressCalculator::getFaseColor($state)),
                TextColumn::make('status_fase_event')
                    ->label('Status Fase Event')
                    ->getStateUsing(fn(TanggalFrekuensiPelaksanaanProject $record) => \App\Utils\Event\EventPhaseStatusCalculator::getPhaseStatusLabel($record))
                    ->badge()
                    ->color(fn(TanggalFrekuensiPelaksanaanProject $record): string => \App\Utils\Event\EventPhaseStatusCalculator::getPhaseStatusColor($record)),
                TextColumn::make('linimasa_event')
                    ->label('Linimasa Event')
                    ->default('Lihat Linimasa')
                    ->color('primary')
                    ->icon('heroicon-m-clock')
                    ->extraAttributes([
                        'style' => 'cursor: pointer; text-decoration: underline;',
                    ])
                    ->action(
                        Action::make('detail_linimasa')
                            ->modalHeading('Detail Linimasa Event')
                            ->modalWidth('7xl')
                            ->modalContent(fn(TanggalFrekuensiPelaksanaanProject $record) => view('filament.components.linimasa-detail', [
                                'record' => $record,
                                'fase' => $this->getFaseBerjalan($record),
                            ]))
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                    ),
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
                    ->getStateUsing(fn(TanggalFrekuensiPelaksanaanProject $record) => \App\Utils\Event\EventStatusCalculator::calculatePlanningStatus($record->linimasaProgramKerja()))
                    ->color(fn(string $state): string => \App\Utils\Event\EventStatusCalculator::getStatusColor($state)),
            ])
            ->filters([])
            ->recordActions([
                Action::make('lihat')
                    ->label(
                        fn(TanggalFrekuensiPelaksanaanProject $record): string =>
                        in_array($this->getFaseBerjalan($record), ['Desain', 'Perencanaan']) ? 'Lihat Planning' : 'Lihat Preparation'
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
