<?php

namespace App\Filament\Widgets\Monitoring;

use App\Enums\StatusFrekuensi;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\PanitiaEventFrekuensi;
use App\Models\ProgramKerja;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Cache\CacheStd;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\EventProgressCalculator;
use App\Utils\ProgramKerja\ProgramKerjaStat;
use App\Utils\Scorecard\MonitoringScorecardDetailHelper;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Contracts\View\View;

class MonitoringStatsOverview extends BaseWidget implements HasActions, HasForms
{
    use HasPageShield;
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    protected ?string $pollingInterval = null;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.monitoring.monitoring-stats-overview';

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    /**
     * Action untuk menampilkan modal drill-down metrik monitoring.
     */
    public function viewMonitoringDetailAction(): Action
    {
        return Action::make('viewMonitoringDetail')
            ->modalHeading(fn (array $arguments) => $arguments['heading'] ?? 'Rincian Metrik Monitoring')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(function (array $arguments): View {
                $key = $arguments['key'] ?? '';
                $filters = $this->filters;

                $data = MonitoringScorecardDetailHelper::getDetailData($key, $filters);

                return view('filament.widgets.monitoring.monitoring-scorecard-detail-modal', [
                    'data' => $data,
                ]);
            });
    }

    protected function getStats(): array
    {
        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize($this->filters['id_organization'] ?? $this->filters['organization_id'] ?? null);
        $orgCacheSuffix = \App\Utils\Monitoring\MonitoringOrgFilter::cacheSuffix($this->filters['id_organization'] ?? $this->filters['organization_id'] ?? null);

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;
        $eventFilter = $this->filters['event_filter'] ?? 'recent_10';
        $statusSelesai = $this->filters['status_selesai'] ?? 'all';
        $faseFilter = $this->filters['fase_filter'] ?? null;
        $monthFilter = $this->filters['month_filter'] ?? null;

        $cacheKey = CacheStd::key(
            'monitoring_scorecard_overview',
            auth()->id(),
            $orgCacheSuffix,
            $tahunPelajaran ?? 'all',
            $eventFilter,
            $statusSelesai,
            $faseFilter ?? 'all',
            $monthFilter ?? 'all'
        );

        return CacheStd::remember($cacheKey, function () use ($orgIds, $tahunPelajaran, $eventFilter, $statusSelesai, $faseFilter, $monthFilter) {
            // 1. Total Project
            $projectQuery = ProgramKerjaStat::getProgramKerjaStats(['tahun_pelajaran' => $tahunPelajaran]);
            if ($orgIds !== null) {
                $projectQuery->whereIn('id_organization', $orgIds);
            }
            $totalProjects = $projectQuery->count();

            // 2. Total Event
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
            if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
                $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNull('lpj_submitted_at'));
            } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
                $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNotNull('lpj_submitted_at'));
            }
            $totalEvents = $eventQuery->count();

            // 3. Filtered Frequencies for Progress Indicators
            $eventIds = $eventQuery->pluck('id');
            $freqQuery = TanggalFrekuensiPelaksanaanProject::query();
            if ($tahunPelajaran) {
                $freqQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            }
            $freqQuery->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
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
                                ]);
                            });
                        })
                        ->whereRaw('tanggal_frekuensi_pelaksanaan_projects.id = (
                            SELECT t2.id FROM tanggal_frekuensi_pelaksanaan_projects t2
                            WHERE t2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
                            ORDER BY t2.tanggal_mulai ASC
                            LIMIT 1
                        )');
                    });
                });

            if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
                $freqQuery->whereNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
            } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
                $freqQuery->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
            }

            if (!empty($monthFilter)) {
                $freqQuery->where(function ($q) use ($monthFilter) {
                    $q->whereMonth('tanggal_mulai', $monthFilter)
                      ->orWhereMonth('tanggal_selesai', $monthFilter);
                });
            }

            $freqIds = $freqQuery->pluck('id')->toArray();

            // 3. Capaian Outcome
            $programKerjaIds = TanggalFrekuensiPelaksanaanProject::whereIn('id', $freqIds)
                ->with('tanggalPelaksanaanKegiatan')
                ->get()
                ->pluck('tanggalPelaksanaanKegiatan.id_program_kerja')
                ->unique()
                ->filter()
                ->values()
                ->toArray();

            $rerataOutcome = 0;
            if (!empty($programKerjaIds)) {
                $pkQuery = ProgramKerja::whereIn('id', $programKerjaIds)->with(['indikatorOutcome']);
                QueryUtils::applyAccessControl($pkQuery);

                $outcomePersentase = $pkQuery->get()
                    ->map(fn($pk) => $pk->capaian_outcome_pct)
                    ->filter(fn($v) => !is_null($v))
                    ->values();

                $rerataOutcome = $outcomePersentase->isNotEmpty() ? round($outcomePersentase->avg(), 1) : 0;
            }

            // 4. Capaian Output Kunci
            $outputData = OutputKunciFrekuensiKegiatan::whereIn('id_tgl_frekuensi', $freqIds)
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
                    return $row->total > 0 ? ($row->filled / $row->total) * 100 : null;
                })->filter(fn($v) => !is_null($v));

                $rerataOutput = $outputPercentages->isNotEmpty() ? round($outputPercentages->avg(), 1) : 0;
            }

            // 5. Partisipasi Peserta
            $partisipasiData = RincianPesertaEventFrekuensi::whereIn('id_tgl_frekuensi', $freqIds)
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
                    return $row->total > 0 ? ($row->hadir / $row->total) * 100 : null;
                })->filter(fn($v) => !is_null($v));

                $rerataPartisipasi = $partisipasiPercentages->isNotEmpty() ? round($partisipasiPercentages->avg(), 1) : 0;
            }

            // 6. Sebaran Fase (Fase Dominan)
            $events = $eventQuery->with(['programKerja', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja'])->get();
            $phasesCount = ['Desain' => 0, 'Perencanaan' => 0, 'Persiapan' => 0, 'Pelaksanaan' => 0, 'Evaluasi' => 0];
            foreach ($events as $ev) {
                $scores = EventProgressCalculator::calculateEventScores($ev);
                $cur = $scores['fase_berjalan'] ?? 'Desain';
                if (isset($phasesCount[$cur])) {
                    $phasesCount[$cur]++;
                }
            }
            arsort($phasesCount);
            $topPhaseName = array_key_first($phasesCount) ?? 'Desain';
            $topPhaseCount = current($phasesCount) ?: 0;

            // 7. Keterlibatan Panitia
            $panitiaQuery = PanitiaEventFrekuensi::query();
            if ($tahunPelajaran) {
                $panitiaQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($tahunPelajaran) {
                        $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                          ->where('id_tahun_pelajaran', $tahunPelajaran);
                    });
            }
            if ($orgIds !== null) {
                $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->whereIn('id_organization', $orgIds));
            }
            if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
                $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi', fn($q) => $q->whereNull('lpj_submitted_at'));
            } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
                $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi', fn($q) => $q->whereNotNull('lpj_submitted_at'));
            }
            $totalPanitia = $panitiaQuery->count();

            // Personal involvement summary for logged in user (if employee)
            $userInvolvementDesc = 'Alokasi panitia guru & karyawan';
            $currentUserId = auth()->id();
            $currentEmployee = \App\Models\Employee::where('user_id', $currentUserId)->first();
            if ($currentEmployee) {
                $userBasePanitiaQuery = PanitiaEventFrekuensi::query()
                    ->whereHas('aktorPanitiaProgramKerja', fn($q) => $q->where('id_employee', $currentEmployee->id));
                if ($tahunPelajaran) {
                    $userBasePanitiaQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                        ->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tahun_pelajaran', $tahunPelajaran));
                }
                if ($orgIds !== null) {
                    $userBasePanitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', fn($q) => $q->whereIn('id_organization', $orgIds));
                }
                if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
                    $userBasePanitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi', fn($q) => $q->whereNull('lpj_submitted_at'));
                } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
                    $userBasePanitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi', fn($q) => $q->whereNotNull('lpj_submitted_at'));
                }

                $userCounts = \App\Utils\Event\EventInvolvementHelper::getInvolvementCounts(
                    $userBasePanitiaQuery,
                    $currentEmployee->id,
                    'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan'
                );

                if ($userCounts['all'] > 0) {
                    $userInvolvementDesc = "Anda: {$userCounts['own']} Event Sendiri · {$userCounts['other']} Event Rekan";
                }
            }

            return [
                Stat::make('Total Project', $totalProjects)
                    ->color('primary')
                    ->description('Klik untuk rincian program kerja')
                    ->descriptionIcon('heroicon-m-briefcase')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewMonitoringDetail', { key: 'total_project', heading: 'Rincian Program Kerja / Project' })",
                    ]),

                Stat::make('Total Event', $totalEvents)
                    ->color('success')
                    ->description('Klik untuk rincian tanggal & jadwal event')
                    ->descriptionIcon('heroicon-m-calendar-days')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewMonitoringDetail', { key: 'total_event', heading: 'Rincian Event & Tanggal Pelaksanaan' })",
                    ]),

                Stat::make('Ketercapaian Outcome', $rerataOutcome . '%')
                    ->color('info')
                    ->description('Rerata pengisian target outcome')
                    ->descriptionIcon('heroicon-m-flag')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewMonitoringDetail', { key: 'capaian_outcome', heading: 'Rincian Indikator Outcome' })",
                    ]),

                Stat::make('Ketercapaian Output', $rerataOutput . '%')
                    ->color('success')
                    ->description('Rerata pengisian output kunci')
                    ->descriptionIcon('heroicon-m-key')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewMonitoringDetail', { key: 'capaian_output', heading: 'Rincian Target Output Kunci' })",
                    ]),

                Stat::make('Partisipasi Peserta', $rerataPartisipasi . '%')
                    ->color('warning')
                    ->description('Rerata kehadiran peserta event')
                    ->descriptionIcon('heroicon-m-user-group')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewMonitoringDetail', { key: 'partisipasi_peserta', heading: 'Rincian Kehadiran Peserta' })",
                    ]),

                Stat::make('Sebaran Fase', "Fase {$topPhaseName} ({$topPhaseCount})")
                    ->color('primary')
                    ->description('Dominasi fase aktif event')
                    ->descriptionIcon('heroicon-m-chart-pie')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewMonitoringDetail', { key: 'sebaran_fase', heading: 'Rincian Sebaran Fase Event' })",
                    ]),

                Stat::make('Keterlibatan SDM', "{$totalPanitia} Penugasan")
                    ->color('danger')
                    ->description($userInvolvementDesc)
                    ->descriptionIcon('heroicon-m-user-plus')
                    ->extraAttributes([
                        'x-on:click' => "\$wire.mountAction('viewMonitoringDetail', { key: 'keterlibatan_panitia', heading: 'Rincian Keterlibatan Panitia' })",
                    ]),
            ];
        });
    }
}
