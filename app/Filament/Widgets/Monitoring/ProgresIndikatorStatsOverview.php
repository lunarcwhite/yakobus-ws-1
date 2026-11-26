<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\ProgramKerja;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\RincianPesertaEventFrekuensi;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Utils\Database\QueryUtils;
use App\Utils\Cache\CacheStd;
use Carbon\Carbon;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Schemas\Components\Group;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ProgresIndikatorStatsOverview extends BaseWidget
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
        $eventFilter = $this->filters['event_filter'] ?? 'recent_10';
        $faseFilter = $this->filters['fase_filter'] ?? null;
        $monthFilter = $this->filters['month_filter'] ?? null;
        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $cacheKey = CacheStd::key(
            'monitoring_progres_indikator',
            auth()->id(),
            $orgCacheSuffix,
            $eventFilter,
            $faseFilter ?? 'all',
            $monthFilter ?? 'all',
            $tahunPelajaran ?? 'all'
        );

        [$rerataOutcome, $rerataOutput, $rerataPartisipasi] = CacheStd::remember($cacheKey, function () use ($orgIds, $eventFilter, $faseFilter, $monthFilter, $tahunPelajaran) {
            // Build base event query
            $eventIds = $this->getFilteredEventIdQuery($orgIds, $eventFilter, $faseFilter, $monthFilter, $tahunPelajaran)
                ->pluck('tanggal_frekuensi_pelaksanaan_projects.id')
                ->toArray();

            if (empty($eventIds)) {
                return [0, 0, 0];
            }

            // 1. Ketercapaian Outcome — rerata % indikator outcome yang aktual-nya terisi per project
            // Get program_kerja IDs from these events
            $programKerjaIds = TanggalFrekuensiPelaksanaanProject::whereIn('id', $eventIds)
                ->with('tanggalPelaksanaanKegiatan')
                ->get()
                ->pluck('tanggalPelaksanaanKegiatan.id_program_kerja')
                ->unique()
                ->filter()
                ->values()
                ->toArray();

            $rerataOutcome = 0;
            if (!empty($programKerjaIds)) {
                $pkQuery = ProgramKerja::whereIn('id', $programKerjaIds)
                    ->with(['indikatorOutcome']);
                QueryUtils::applyAccessControl($pkQuery);

                $outcomePersentase = $pkQuery->get()
                    ->map(fn($pk) => $pk->capaian_outcome_pct)
                    ->filter(fn($v) => !is_null($v))
                    ->values();

                $rerataOutcome = $outcomePersentase->isNotEmpty()
                    ? round($outcomePersentase->avg(), 1)
                    : 0;
            }

            // 2. Ketercapaian Output — rerata % output kunci yang aktual-nya terisi per event
            $outputData = OutputKunciFrekuensiKegiatan::whereIn('id_tgl_frekuensi', $eventIds)
                ->selectRaw("
                    id_tgl_frekuensi,
                    COUNT(*) as total,
                    SUM(CASE WHEN aktual IS NOT NULL AND aktual != '' THEN 1 ELSE 0 END) as filled
                ")
                ->groupBy('id_tgl_frekuensi')
                ->get();

            $rerataOutput = 0;
            if ($outputData->isNotEmpty()) {
                $outputPercentages = $outputData->map(function ($row) {
                    if ($row->total == 0) {
                        return null;
                    }
                    return ($row->filled / $row->total) * 100;
                })->filter(fn($v) => !is_null($v));

                $rerataOutput = $outputPercentages->isNotEmpty()
                    ? round($outputPercentages->avg(), 1)
                    : 0;
            }

            // 3. Partisipasi Peserta — rerata % kehadiran peserta per event
            $partisipasiData = RincianPesertaEventFrekuensi::whereIn('id_tgl_frekuensi', $eventIds)
                ->selectRaw("
                    id_tgl_frekuensi,
                    COUNT(*) as total,
                    SUM(CASE WHEN kehadiran = 1 THEN 1 ELSE 0 END) as hadir
                ")
                ->groupBy('id_tgl_frekuensi')
                ->get();

            $rerataPartisipasi = 0;
            if ($partisipasiData->isNotEmpty()) {
                $partisipasiPercentages = $partisipasiData->map(function ($row) {
                    if ($row->total == 0) {
                        return null;
                    }
                    return ($row->hadir / $row->total) * 100;
                })->filter(fn($v) => !is_null($v));

                $rerataPartisipasi = $partisipasiPercentages->isNotEmpty()
                    ? round($partisipasiPercentages->avg(), 1)
                    : 0;
            }

            return [$rerataOutcome, $rerataOutput, $rerataPartisipasi];
        });

        return [
            Group::make([
                Stat::make('Ketercapaian Outcome', $rerataOutcome . '%')
                    ->color('primary')
                    ->description('Rerata % indikator outcome yang aktual-nya terisi')
                    ->descriptionIcon('heroicon-m-flag'),

                Stat::make('Ketercapaian Output', $rerataOutput . '%')
                    ->color('success')
                    ->description('Rerata % output kunci event yang aktual-nya terisi')
                    ->descriptionIcon('heroicon-m-key'),

                Stat::make('Partisipasi Peserta', $rerataPartisipasi . '%')
                    ->color('warning')
                    ->description('Rerata % kehadiran peserta seluruh event')
                    ->descriptionIcon('heroicon-m-user-group'),
            ])->columns(3)->columnSpanFull(),
        ];
    }

    /**
     * Build the filtered event query, mirroring MonitoringEventTableWidget's logic.
     */
    protected function getFilteredEventIdQuery(mixed $orgIds, ?string $eventFilter, ?string $faseFilter, ?string $monthFilter, ?string $tahunPelajaran = null)
    {
        // $orgIds sudah dinormalisasi oleh getStats(): null = semua unit, array = filter whereIn (termasuk [] fail-closed).
        $normalizedOrgIds = is_array($orgIds) ? $orgIds : \App\Utils\Monitoring\MonitoringOrgFilter::normalize($orgIds);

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

        $query = TanggalFrekuensiPelaksanaanProject::query();
        if ($tahunPelajaran) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $query->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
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
            });

        if ($normalizedOrgIds !== null) {
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($normalizedOrgIds) {
                $q->whereIn('id_organization', $normalizedOrgIds);
            });
        }

        if ($monthFilter) {
            $query->where(function ($q) use ($monthFilter) {
                $q->whereMonth('tanggal_mulai', $monthFilter)
                    ->orWhereMonth('tanggal_selesai', $monthFilter);
            });
        }

        if ($eventFilter === 'recent_10') {
            $query->limit(10);
        } elseif ($eventFilter === 'recent_20') {
            $query->limit(20);
        } elseif ($eventFilter === 'incomplete') {
            $query->where(function ($q) {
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
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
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
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', '!=', StatusApproval::DIAPPROVE_PLH);
            });
        } elseif ($faseFilter === 'Perencanaan') {
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
                ->where(function ($q) {
                    $q->whereNull('status_perencanaan')
                        ->orWhere('status_perencanaan', '!=', StatusPerencanaan::APPROVED);
                });
        } elseif ($faseFilter === 'Persiapan') {
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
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
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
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
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) {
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

        $query->orderBy('tanggal_mulai', 'asc');

        return $query;
    }
}
