<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Utils\Database\QueryUtils;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ProgresIndikatorEventTableWidget extends TableWidget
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

    public function table(Table $table): Table
    {
        $orgId = $this->filters['id_organization'] ?? null;
        $eventFilter = $this->filters['event_filter'] ?? 'recent_10';
        $faseFilter = $this->filters['fase_filter'] ?? null;
        $monthFilter = $this->filters['month_filter'] ?? null;
        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        // Build base event query (mirroring MonitoringEventTableWidget)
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
                'tanggalPelaksanaanKegiatan.programKerja.indikatorOutcome',
                'tanggalPelaksanaanKegiatan.employee',
                'outputKunciFrekuensiKegiatan',
                'rincianPeserta',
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

        if ($orgId) {
            $freqQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($orgId) {
                $q->where('id_organization', $orgId);
            });
        }

        if ($monthFilter) {
            $freqQuery->where(function ($q) use ($monthFilter) {
                $q->whereMonth('tanggal_mulai', $monthFilter)
                    ->orWhereMonth('tanggal_selesai', $monthFilter);
            });
        }

        if ($eventFilter === 'recent_10') {
            $freqQuery->limit(10);
        } elseif ($eventFilter === 'recent_20') {
            $freqQuery->limit(20);
        } elseif ($eventFilter === 'incomplete') {
            $freqQuery->where(function ($q) {
                $q->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($sq) {
                    $sq->where('status_approval', '!=', StatusApproval::DIAPPROVE_PLH);
                })
                    ->orWhere('status_perencanaan', '!=', StatusPerencanaan::APPROVED)
                    ->orWhereNull('status_perencanaan')
                    ->orWhere(function ($sq) {
                        $sq->whereNull('status_persiapan')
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
                ->where(function ($q) {
                    $q->whereNotNull('status_persiapan')
                        ->orWhere(function ($sq) {
                            $sq->whereHas('linimasaProgramKerja', function ($l) {
                                $l->where('input_phase', 'Preparation');
                            })
                                ->whereDoesntHave('linimasaProgramKerja', function ($l) {
                                    $l->where('input_phase', 'Preparation')
                                        ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                                });
                        });
                });
        }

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
            ->heading('Progres Indikator Outcome, Output & Partisipasi')
            ->description('Detail persentase ketercapaian per event')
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
                TextColumn::make('persen_outcome')
                    ->label('% Outcome')
                    ->getStateUsing(function (TanggalFrekuensiPelaksanaanProject $record): string {
                        $programKerja = $record->tanggalPelaksanaanKegiatan?->programKerja;
                        if (!$programKerja) {
                            return '-';
                        }
                        $pct = $programKerja->capaian_outcome_pct;
                        return is_null($pct) ? '-' : $pct . '%';
                    })
                    ->alignCenter()
                    ->color(fn($state) => $this->percentageColor($state)),
                TextColumn::make('persen_output')
                    ->label('% Output')
                    ->getStateUsing(function (TanggalFrekuensiPelaksanaanProject $record): string {
                        $outputs = $record->outputKunciFrekuensiKegiatan;
                        $total = $outputs->count();
                        if ($total === 0) {
                            return '-';
                        }
                        $filled = $outputs->filter(fn($o) => !is_null($o->aktual) && $o->aktual !== '')->count();
                        return round(($filled / $total) * 100, 1) . '%';
                    })
                    ->alignCenter()
                    ->color(fn($state) => $this->percentageColor($state)),
                TextColumn::make('persen_kehadiran')
                    ->label('% Kehadiran')
                    ->getStateUsing(function (TanggalFrekuensiPelaksanaanProject $record): string {
                        $peserta = $record->rincianPeserta;
                        $total = $peserta->count();
                        if ($total === 0) {
                            return '-';
                        }
                        $hadir = $peserta->where('kehadiran', true)->count();
                        return round(($hadir / $total) * 100, 1) . '%';
                    })
                    ->alignCenter()
                    ->color(fn($state) => $this->percentageColor($state)),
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

                            return $formatDate($minDate) . ' - ' . $formatDate($maxDate);
                        }

                        return $formatDate($record->tanggal_mulai) . ' - ' . $formatDate($record->tanggal_selesai);
                    }),
            ])
            ->filters([])
            ->recordActions([]);
    }

    protected function percentageColor(?string $state): string
    {
        if ($state === null || $state === '-' || $state === '') {
            return 'gray';
        }

        $value = (float) rtrim($state, '%');

        return match (true) {
            $value >= 80 => 'success',
            $value >= 50 => 'warning',
            $value > 0 => 'danger',
            default => 'gray',
        };
    }
}
