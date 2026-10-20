<?php

namespace App\Utils\Scorecard;

use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use App\Models\AktorPanitiaProgramKerja;
use App\Models\Employee;
use App\Models\IndikatorOutcome;
use App\Models\Organization;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\PanitiaEventFrekuensi;
use App\Models\ProgramKerja;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\EventInvolvementHelper;
use App\Utils\Event\EventProgressCalculator;
use App\Utils\ProgramKerja\ProgramKerjaStat;
use Carbon\Carbon;

class MonitoringScorecardDetailHelper
{
    /**
     * Entry point untuk mendapatkan data drill-down modal berdasarkan key scorecard monitoring.
     *
     * @param string $key Kunci metrik monitoring
     * @param array $filters Filter halaman (id_organization, tahun_pelajaran, event_filter, fase_filter, month_filter)
     * @return array
     */
    public static function getDetailData(string $key, array $filters = []): array
    {
        return match ($key) {
            'total_project'        => self::getTotalProjectDetail($filters),
            'total_event'          => self::getTotalEventDetail($filters),
            'capaian_outcome'      => self::getCapaianOutcomeDetail($filters),
            'capaian_output'       => self::getCapaianOutputDetail($filters),
            'partisipasi_peserta'  => self::getPartisipasiPesertaDetail($filters),
            'sebaran_fase'         => self::getSebaranFaseDetail($filters),
            'keterlibatan_panitia' => self::getKeterlibatanPanitiaDetail($filters),
            default                => self::getFallbackDetail($key, $filters),
        };
    }

    /**
     * Helper base query TanggalFrekuensiPelaksanaanProject yang diselaraskan dengan filter monitoring.
     */
    protected static function getFilteredFrequencyIds(array $filters): array
    {
        $orgId = $filters['id_organization'] ?? $filters['organization_id'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;
        $eventFilter = $filters['event_filter'] ?? 'all';
        $faseFilter = $filters['fase_filter'] ?? null;
        $monthFilter = $filters['month_filter'] ?? null;

        $eventQuery = TanggalPelaksanaanKegiatan::query();
        if ($tahunPelajaran) {
            $eventQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $tahunPelajaran);
                });
        }
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        if ($orgId) {
            $eventQuery->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId));
        }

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

        if (!empty($monthFilter)) {
            $query->where(function ($q) use ($monthFilter) {
                $q->whereMonth('tanggal_mulai', $monthFilter)
                  ->orWhereMonth('tanggal_selesai', $monthFilter);
            });
        }

        $statusSelesai = $filters['status_selesai'] ?? 'all';
        if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
            $query->whereNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
        } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
            $query->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
        }

        return $query->pluck('id')->toArray();
    }

    /**
     * 1. Rincian Total Project / Program Kerja
     */
    protected static function getTotalProjectDetail(array $filters): array
    {
        $orgId = $filters['id_organization'] ?? $filters['organization_id'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;

        $projectQuery = ProgramKerjaStat::getProgramKerjaStats(['tahun_pelajaran' => $tahunPelajaran]);
        if ($orgId) {
            $projectQuery->where('id_organization', $orgId);
        }

        $projects = $projectQuery->with(['organization', 'tanggalPelaksanaanKegiatan', 'outcome.indikatorOutcome'])->get();

        $totalProjects = $projects->count();
        $approvedPlh = $projects->filter(function ($pk) {
            $val = $pk->status_approval instanceof StatusApproval ? $pk->status_approval->value : (int) $pk->status_approval;
            return $val === StatusApproval::DIAPPROVE_PLH->value;
        })->count();
        $inReview = $projects->filter(function ($pk) {
            $val = $pk->status_approval instanceof StatusApproval ? $pk->status_approval->value : (int) $pk->status_approval;
            return $val === StatusApproval::DIAJUKAN_KE_PLH->value;
        })->count();
        $approvedKu = $projects->filter(function ($pk) {
            $val = $pk->status_approval instanceof StatusApproval ? $pk->status_approval->value : (int) $pk->status_approval;
            return $val === StatusApproval::DIAPPROVE_KEPALA_UNIT->value;
        })->count();
        $draft = $totalProjects - ($approvedPlh + $inReview + $approvedKu);

        $projectList = [];
        foreach ($projects as $pk) {
            $capaianPct = $pk->capaian_outcome_pct;
            $statusApprovalEnum = $pk->status_approval instanceof StatusApproval
                ? $pk->status_approval
                : StatusApproval::tryFrom((int) $pk->status_approval);

            $projectList[] = [
                'id'            => $pk->id,
                'nama_proker'   => $pk->nama_program_kerja,
                'kode_proker'   => $pk->kode_program_kerja ?? '-',
                'unit'          => $pk->organization?->nama_organization ?? '-',
                'status'        => $statusApprovalEnum?->getLabel() ?? 'Draft',
                'status_color'  => $statusApprovalEnum?->getColor() ?? 'gray',
                'total_event'   => $pk->tanggalPelaksanaanKegiatan->count() . ' Event',
                'capaian_pct'   => !is_null($capaianPct) ? number_format($capaianPct, 1, ',', '.') . '%' : '-',
                'capaian_raw'   => $capaianPct ?? 0,
            ];
        }

        return [
            'type'        => 'total_project',
            'title'       => 'Rincian Program Kerja / Project Terdaftar',
            'description' => 'Daftar seluruh program kerja yang berada dalam cakupan hak akses pengguna dan tahun pelajaran aktif.',
            'kpis'        => [
                [
                    'label' => 'Total Project',
                    'value' => $totalProjects . ' Project',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Disetujui PLH',
                    'value' => $approvedPlh . ' Project',
                    'color' => 'success',
                ],
                [
                    'label' => 'Review PLH',
                    'value' => $inReview . ' Project',
                    'color' => 'warning',
                ],
                [
                    'label' => 'Review Unit / Draft',
                    'value' => ($approvedKu + $draft) . ' Project',
                    'color' => 'gray',
                ],
            ],
            'projects' => $projectList,
        ];
    }

    /**
     * 2. Rincian Total Event / Tanggal Pelaksanaan
     */
    protected static function getTotalEventDetail(array $filters): array
    {
        $orgId = $filters['id_organization'] ?? $filters['organization_id'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;

        $eventQuery = TanggalPelaksanaanKegiatan::query();
        if ($tahunPelajaran) {
            $eventQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $tahunPelajaran);
                });
        }
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        if ($orgId) {
            $eventQuery->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId));
        }

        $statusSelesai = $filters['status_selesai'] ?? 'all';
        $eventFilter = $filters['event_filter'] ?? 'all';
        if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
            $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNull('lpj_submitted_at'));
        } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
            $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNotNull('lpj_submitted_at'));
        }

        $events = $eventQuery->with([
            'programKerja.organization',
            'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja',
            'biWeeklyDates'
        ])->get();

        $totalEvents = $events->count();
        $multiCount = 0;
        $singleCount = 0;

        $eventList = [];
        foreach ($events as $ev) {
            $frekEnum = $ev->frekuensi instanceof StatusFrekuensi
                ? $ev->frekuensi
                : StatusFrekuensi::tryFrom((int) $ev->frekuensi);

            if ($frekEnum?->isMultiTanggal()) {
                $multiCount++;
            } else {
                $singleCount++;
            }

            $scores = EventProgressCalculator::calculateEventScores($ev);
            $fase = $scores['fase_berjalan'] ?? 'Desain';
            $progressPct = $scores['persentase_total'] ?? 0;

            $eventList[] = [
                'id'            => $ev->id,
                'nama_kegiatan' => $ev->nama_kegiatan ?? 'Unnamed Event',
                'program_kerja' => $ev->programKerja?->nama_program_kerja ?? '-',
                'unit'          => $ev->programKerja?->organization?->nama_organization ?? '-',
                'frekuensi'     => $frekEnum?->getLabel() ?? 'Sekali',
                'jadwal_display'=> DisplayJadwalPelaksanaan::fetch($ev)[0] ?? '-',
                'fase'          => $fase,
                'fase_color'    => match ($fase) {
                    'Desain' => 'gray',
                    'Perencanaan' => 'info',
                    'Persiapan' => 'warning',
                    'Pelaksanaan' => 'primary',
                    'Evaluasi' => 'success',
                    default => 'gray',
                },
                'progress_pct'  => number_format($progressPct, 1, ',', '.') . '%',
                'progress_raw'  => $progressPct,
            ];
        }

        return [
            'type'        => 'total_event',
            'title'       => 'Rincian Event & Tanggal Pelaksanaan',
            'description' => 'Daftar seluruh event kegiatan dengan status fase berjalan dan jadwal pelaksanaan.',
            'kpis'        => [
                [
                    'label' => 'Total Event Terdaftar',
                    'value' => $totalEvents . ' Event',
                    'color' => 'success',
                ],
                [
                    'label' => 'Multi-Tanggal (Periodik)',
                    'value' => $multiCount . ' Event',
                    'color' => 'info',
                ],
                [
                    'label' => 'Single-Tanggal (Kontinu)',
                    'value' => $singleCount . ' Event',
                    'color' => 'primary',
                ],
            ],
            'events' => $eventList,
        ];
    }

    /**
     * 3. Rincian Ketercapaian Outcome
     */
    protected static function getCapaianOutcomeDetail(array $filters): array
    {
        $freqIds = self::getFilteredFrequencyIds($filters);
        $programKerjaIds = TanggalFrekuensiPelaksanaanProject::whereIn('id', $freqIds)
            ->with('tanggalPelaksanaanKegiatan')
            ->get()
            ->pluck('tanggalPelaksanaanKegiatan.id_program_kerja')
            ->unique()
            ->filter()
            ->values()
            ->toArray();

        $outcomes = [];
        $totalIndikator = 0;
        $terisiIndikator = 0;

        if (!empty($programKerjaIds)) {
            $pkQuery = ProgramKerja::whereIn('id', $programKerjaIds)
                ->with(['organization', 'outcome.indikatorOutcome']);
            QueryUtils::applyAccessControl($pkQuery);

            foreach ($pkQuery->get() as $pk) {
                foreach ($pk->outcome as $oc) {
                    foreach ($oc->indikatorOutcome as $ind) {
                        $totalIndikator++;
                        $isFilled = !is_null($ind->aktual) && trim((string) $ind->aktual) !== '';
                        if ($isFilled) {
                            $terisiIndikator++;
                        }

                        $outcomes[] = [
                            'id'            => $ind->id,
                            'program_kerja' => $pk->nama_program_kerja,
                            'unit'          => $pk->organization?->nama_organization ?? '-',
                            'kode_outcome'  => $oc->kode_outcome ?? '-',
                            'indikator'     => $ind->indikator_outcome ?? '-',
                            'aktual'        => $ind->aktual ?? 'Belum Diisi',
                            'status'        => $isFilled ? 'Terisi (Selesai)' : 'Belum Diisi',
                            'status_color'  => $isFilled ? 'success' : 'warning',
                        ];
                    }
                }
            }
        }

        $rerataOutcome = $totalIndikator > 0 ? round(($terisiIndikator / $totalIndikator) * 100, 1) : 0.0;

        return [
            'type'        => 'capaian_outcome',
            'title'       => 'Rincian Ketercapaian Indikator Outcome',
            'description' => 'Evaluasi pengisian target aktual indikator outcome pada seluruh program kerja terfilter.',
            'kpis'        => [
                [
                    'label' => 'Rata-rata Capaian Outcome',
                    'value' => number_format($rerataOutcome, 1, ',', '.') . '%',
                    'color' => $rerataOutcome >= 80 ? 'success' : ($rerataOutcome >= 50 ? 'warning' : 'danger'),
                ],
                [
                    'label' => 'Total Indikator',
                    'value' => $totalIndikator . ' Indikator',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Aktual Terisi',
                    'value' => $terisiIndikator . ' Indikator',
                    'color' => 'success',
                ],
                [
                    'label' => 'Belum Terisi',
                    'value' => ($totalIndikator - $terisiIndikator) . ' Indikator',
                    'color' => 'danger',
                ],
            ],
            'outcomes' => $outcomes,
        ];
    }

    /**
     * 4. Rincian Ketercapaian Output Kunci
     */
    protected static function getCapaianOutputDetail(array $filters): array
    {
        $freqIds = self::getFilteredFrequencyIds($filters);

        $outputList = [];
        $totalOutput = 0;
        $filledOutput = 0;

        if (!empty($freqIds)) {
            $outputRecords = OutputKunciFrekuensiKegiatan::whereIn('id_tgl_frekuensi', $freqIds)
                ->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization'])
                ->get();

            foreach ($outputRecords as $out) {
                $totalOutput++;
                $isFilled = !is_null($out->aktual) && trim((string) $out->aktual) !== '';
                if ($isFilled) {
                    $filledOutput++;
                }

                $freq = $out->tanggalFrekuensiPelaksanaanProject;
                $ev = $freq?->tanggalPelaksanaanKegiatan;
                $pelaksanaanUrl = $freq ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $freq->id])) . '?relation=output_kunci' : null;

                $outputList[] = [
                    'id'            => $out->id,
                    'nama_kegiatan' => $ev?->nama_kegiatan ?? 'Unnamed Event',
                    'program_kerja' => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'unit'          => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'output_kunci'  => $out->output_kunci ?? '-',
                    'target'        => $out->target ?? '-',
                    'aktual'        => $out->aktual ?? 'Belum Diisi',
                    'status'        => $isFilled ? 'Terisi' : 'Belum Diisi',
                    'status_color'  => $isFilled ? 'success' : 'warning',
                    'url'           => $pelaksanaanUrl,
                ];
            }
        }

        $rerataOutput = $totalOutput > 0 ? round(($filledOutput / $totalOutput) * 100, 1) : 0.0;

        return [
            'type'        => 'capaian_output',
            'title'       => 'Rincian Ketercapaian Output Kunci Event',
            'description' => 'Pemantauan pengisian target output kunci per frekuensi pelaksanaan kegiatan.',
            'kpis'        => [
                [
                    'label' => 'Rata-rata Capaian Output',
                    'value' => number_format($rerataOutput, 1, ',', '.') . '%',
                    'color' => $rerataOutput >= 80 ? 'success' : ($rerataOutput >= 50 ? 'warning' : 'danger'),
                ],
                [
                    'label' => 'Total Output Kunci',
                    'value' => $totalOutput . ' Output',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Aktual Terisi',
                    'value' => $filledOutput . ' Output',
                    'color' => 'success',
                ],
                [
                    'label' => 'Belum Terisi',
                    'value' => ($totalOutput - $filledOutput) . ' Output',
                    'color' => 'danger',
                ],
            ],
            'outputs' => $outputList,
        ];
    }

    /**
     * 5. Rincian Partisipasi & Kehadiran Peserta
     */
    protected static function getPartisipasiPesertaDetail(array $filters): array
    {
        $freqIds = self::getFilteredFrequencyIds($filters);

        $partisipasiList = [];
        $totalPeserta = 0;
        $totalHadir = 0;

        if (!empty($freqIds)) {
            $records = RincianPesertaEventFrekuensi::whereIn('id_tgl_frekuensi', $freqIds)
                ->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization'])
                ->get()
                ->groupBy('id_tgl_frekuensi');

            foreach ($records as $fId => $pesertas) {
                $pesertaCount = $pesertas->count();
                if ($pesertaCount === 0) {
                    continue;
                }

                $hadirCount = $pesertas->where('kehadiran', true)->count();
                $totalPeserta += $pesertaCount;
                $totalHadir += $hadirCount;

                $pct = $pesertaCount > 0 ? round(($hadirCount / $pesertaCount) * 100, 1) : 0;
                $firstRow = $pesertas->first();
                $freq = $firstRow?->tanggalFrekuensiPelaksanaanProject;
                $ev = $freq?->tanggalPelaksanaanKegiatan;

                $partisipasiList[] = [
                    'id'              => $fId,
                    'nama_kegiatan'   => $ev?->nama_kegiatan ?? 'Unnamed Event',
                    'unit'            => $ev?->programKerja?->organization?->nama_organization ?? '-',
                    'tanggal_display' => $freq?->tanggal_mulai ? Carbon::parse($freq->tanggal_mulai)->format('d M Y') : '-',
                    'terdaftar'       => $pesertaCount . ' Orang',
                    'hadir'           => $hadirCount . ' Orang',
                    'kehadiran_pct'   => number_format($pct, 1, ',', '.') . '%',
                    'status_color'    => $pct >= 80 ? 'success' : ($pct >= 50 ? 'warning' : 'danger'),
                ];
            }
        }

        $rerataPartisipasi = $totalPeserta > 0 ? round(($totalHadir / $totalPeserta) * 100, 1) : 0.0;

        return [
            'type'        => 'partisipasi_peserta',
            'title'       => 'Rincian Partisipasi & Kehadiran Peserta Event',
            'description' => 'Rekapitulasi tingkat kehadiran peserta terdaftar pada setiap frekuensi pelaksanaan kegiatan.',
            'kpis'        => [
                [
                    'label' => 'Rata-rata Partisipasi',
                    'value' => number_format($rerataPartisipasi, 1, ',', '.') . '%',
                    'color' => $rerataPartisipasi >= 80 ? 'success' : ($rerataPartisipasi >= 50 ? 'warning' : 'danger'),
                ],
                [
                    'label' => 'Total Peserta Terdaftar',
                    'value' => number_format($totalPeserta, 0, ',', '.') . ' Orang',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Total Hadir',
                    'value' => number_format($totalHadir, 0, ',', '.') . ' Orang',
                    'color' => 'success',
                ],
                [
                    'label' => 'Tidak Hadir',
                    'value' => number_format($totalPeserta - $totalHadir, 0, ',', '.') . ' Orang',
                    'color' => 'danger',
                ],
            ],
            'partisipasi' => $partisipasiList,
        ];
    }

    /**
     * 6. Rincian Sebaran Fase Event (Desain s/d Evaluasi/LPJ)
     */
    protected static function getSebaranFaseDetail(array $filters): array
    {
        $orgId = $filters['id_organization'] ?? $filters['organization_id'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;

        $eventQuery = TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja.organization', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja']);

        if ($tahunPelajaran) {
            $eventQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $tahunPelajaran);
                });
        }
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        if ($orgId) {
            $eventQuery->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId));
        }

        $statusSelesai = $filters['status_selesai'] ?? 'all';
        $eventFilter = $filters['event_filter'] ?? 'all';
        if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
            $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNull('lpj_submitted_at'));
        } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
            $eventQuery->whereHas('tanggalFrekuensiPelaksanaanProject', fn($q) => $q->whereNotNull('lpj_submitted_at'));
        }

        $events = $eventQuery->get();
        $phasesCount = [
            'Desain'      => 0,
            'Perencanaan' => 0,
            'Persiapan'   => 0,
            'Pelaksanaan' => 0,
            'Evaluasi'    => 0,
        ];

        $eventsByPhase = [];
        foreach ($events as $ev) {
            $scores = EventProgressCalculator::calculateEventScores($ev);
            $currentPhase = $scores['fase_berjalan'] ?? 'Desain';
            if (isset($phasesCount[$currentPhase])) {
                $phasesCount[$currentPhase]++;
            }

            $frekEnum = $ev->frekuensi instanceof StatusFrekuensi
                ? $ev->frekuensi
                : StatusFrekuensi::tryFrom((int) $ev->frekuensi);

            $progressPct = $scores['persentase_total'] ?? 0;

            $eventsByPhase[] = [
                'id'            => $ev->id,
                'nama_kegiatan' => $ev->nama_kegiatan ?? 'Unnamed Event',
                'program_kerja' => $ev->programKerja?->nama_program_kerja ?? '-',
                'unit'          => $ev->programKerja?->organization?->nama_organization ?? '-',
                'frekuensi'     => $frekEnum?->getLabel() ?? 'Sekali',
                'fase'          => $currentPhase,
                'fase_color'    => match ($currentPhase) {
                    'Desain' => 'gray',
                    'Perencanaan' => 'info',
                    'Persiapan' => 'warning',
                    'Pelaksanaan' => 'primary',
                    'Evaluasi' => 'success',
                    default => 'gray',
                },
                'jadwal_display'=> DisplayJadwalPelaksanaan::fetch($ev)[0] ?? '-',
                'progress_pct'  => number_format($progressPct, 1, ',', '.') . '%',
                'progress_raw'  => $progressPct,
            ];
        }

        $total = count($events);
        $phaseBreakdown = [
            [
                'fase'        => 'Desain',
                'deskripsi'   => 'Penyusunan kerangka kerja dan approval awal',
                'count'       => $phasesCount['Desain'] . ' Event',
                'percentage'  => $total > 0 ? number_format(($phasesCount['Desain'] / $total) * 100, 1, ',', '.') . '%' : '0%',
                'color'       => 'gray',
            ],
            [
                'fase'        => 'Perencanaan',
                'deskripsi'   => 'Rincian anggaran, panitia, tujuan, materi, dan rundown',
                'count'       => $phasesCount['Perencanaan'] . ' Event',
                'percentage'  => $total > 0 ? number_format(($phasesCount['Perencanaan'] / $total) * 100, 1, ',', '.') . '%' : '0%',
                'color'       => 'info',
            ],
            [
                'fase'        => 'Persiapan',
                'deskripsi'   => 'Pencairan dana, validasi logistik & daftar peserta',
                'count'       => $phasesCount['Persiapan'] . ' Event',
                'percentage'  => $total > 0 ? number_format(($phasesCount['Persiapan'] / $total) * 100, 1, ',', '.') . '%' : '0%',
                'color'       => 'warning',
            ],
            [
                'fase'        => 'Pelaksanaan',
                'deskripsi'   => 'Eksekusi kegiatan di lapangan & presensi kehadiran',
                'count'       => $phasesCount['Pelaksanaan'] . ' Event',
                'percentage'  => $total > 0 ? number_format(($phasesCount['Pelaksanaan'] / $total) * 100, 1, ',', '.') . '%' : '0%',
                'color'       => 'primary',
            ],
            [
                'fase'        => 'Evaluasi / LPJ',
                'deskripsi'   => 'Pelaporan LPJ, pertanggungjawaban realisasi & evaluasi capaian',
                'count'       => $phasesCount['Evaluasi'] . ' Event',
                'percentage'  => $total > 0 ? number_format(($phasesCount['Evaluasi'] / $total) * 100, 1, ',', '.') . '%' : '0%',
                'color'       => 'success',
            ],
        ];

        return [
            'type'        => 'sebaran_fase',
            'title'       => 'Rincian Sebaran Fase Event',
            'description' => 'Distribusi seluruh event berdasarkan tahapan siklus hidup pelaksanaan (Fase 1 s/d Fase 5).',
            'kpis'        => [
                [
                    'label' => 'Fase Desain',
                    'value' => $phasesCount['Desain'] . ' Event',
                    'color' => 'gray',
                ],
                [
                    'label' => 'Fase Perencanaan',
                    'value' => $phasesCount['Perencanaan'] . ' Event',
                    'color' => 'info',
                ],
                [
                    'label' => 'Fase Persiapan',
                    'value' => $phasesCount['Persiapan'] . ' Event',
                    'color' => 'warning',
                ],
                [
                    'label' => 'Fase Pelaksanaan',
                    'value' => $phasesCount['Pelaksanaan'] . ' Event',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Fase Evaluasi / LPJ',
                    'value' => $phasesCount['Evaluasi'] . ' Event',
                    'color' => 'success',
                ],
            ],
            'phase_breakdown' => $phaseBreakdown,
            'events_by_phase' => $eventsByPhase,
            'events'          => $eventsByPhase,
        ];
    }

    /**
     * 7. Rincian Keterlibatan SDM & Panitia Event
     */
    protected static function getKeterlibatanPanitiaDetail(array $filters): array
    {
        $orgId = $filters['id_organization'] ?? $filters['organization_id'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $tahunPelajaran = $filters['tahun_pelajaran'] ?? null;

        $panitiaQuery = PanitiaEventFrekuensi::query()
            ->with([
                'peranPanitia',
                'aktorPanitiaProgramKerja.employee.organization',
                'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization'
            ]);

        if ($tahunPelajaran) {
            $panitiaQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($tahunPelajaran) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $tahunPelajaran);
                });
        }
        if ($orgId) {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($orgId) {
                $q->where('id_organization', $orgId);
            });
        }

        $statusSelesai = $filters['status_selesai'] ?? 'all';
        $eventFilter = $filters['event_filter'] ?? 'all';
        if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi', fn($q) => $q->whereNull('lpj_submitted_at'));
        } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi', fn($q) => $q->whereNotNull('lpj_submitted_at'));
        }

        $panitiaRecords = $panitiaQuery->get();
        $totalPenugasan = $panitiaRecords->count();

        $employeeInvolvement = [];
        $panitiaList = [];
        $totalOwnEvents = 0;
        $totalOtherEvents = 0;

        foreach ($panitiaRecords as $p) {
            $ev = $p->tanggalPelaksanaanKegiatanFrekuensi?->tanggalPelaksanaanKegiatan;
            $peran = $p->peranPanitia?->peran_panitia ?? 'Anggota Panitia';

            if ($p->aktorPanitiaProgramKerja && $p->aktorPanitiaProgramKerja->isNotEmpty()) {
                foreach ($p->aktorPanitiaProgramKerja as $aktor) {
                    $emp = $aktor->employee;
                    $empId = $emp?->id;
                    $empName = $emp?->nama ?? 'Unknown SDM';
                    $unitName = $emp?->organizations?->first()?->nama_organization ?? ($emp?->unit ?? '-');

                    $isOwn = $empId ? EventInvolvementHelper::isOwnEvent($p->tanggalPelaksanaanKegiatanFrekuensi, $empId) : false;
                    if ($isOwn) {
                        $totalOwnEvents++;
                    } else {
                        $totalOtherEvents++;
                    }

                    if ($empId) {
                        if (!isset($employeeInvolvement[$empId])) {
                            $employeeInvolvement[$empId] = [
                                'id'          => $empId,
                                'nama'        => $empName,
                                'unit'        => $unitName,
                                'total_event' => 0,
                            ];
                        }
                        $employeeInvolvement[$empId]['total_event']++;
                    }

                    $panitiaList[] = [
                        'id'                => $p->id,
                        'nama_pegawai'      => $empName,
                        'unit_pegawai'      => $unitName,
                        'peran'             => $peran,
                        'nama_kegiatan'     => $ev?->nama_kegiatan ?? 'Unnamed Event',
                        'proker'            => $ev?->programKerja?->nama_program_kerja ?? '-',
                        'is_own'            => $isOwn,
                        'involvement_label' => $isOwn ? 'Event Sendiri' : 'Event Rekan',
                        'pic_name'          => $ev?->employee?->nama ?? '-',
                    ];
                }
            } else {
                $totalOtherEvents++;
                $panitiaList[] = [
                    'id'                => $p->id,
                    'nama_pegawai'      => 'Belum Ditugaskan',
                    'unit_pegawai'      => '-',
                    'peran'             => $peran,
                    'nama_kegiatan'     => $ev?->nama_kegiatan ?? 'Unnamed Event',
                    'proker'            => $ev?->programKerja?->nama_program_kerja ?? '-',
                    'is_own'            => false,
                    'involvement_label' => 'Event Rekan',
                    'pic_name'          => $ev?->employee?->nama ?? '-',
                ];
            }
        }

        usort($employeeInvolvement, fn($a, $b) => $b['total_event'] <=> $a['total_event']);
        $totalPegawaiUnik = count($employeeInvolvement);
        $avgPenugasan = $totalPegawaiUnik > 0 ? round($totalPenugasan / $totalPegawaiUnik, 1) : 0;

        // User summary if logged-in user is an employee
        $userSummary = null;
        $currentUserId = auth()->id();
        $currentEmployee = $currentUserId ? Employee::where('user_id', $currentUserId)->first() : null;
        if ($currentEmployee) {
            $userOwnCount = 0;
            $userOtherCount = 0;
            foreach ($panitiaRecords as $p) {
                if ($p->aktorPanitiaProgramKerja) {
                    foreach ($p->aktorPanitiaProgramKerja as $aktor) {
                        if ((int) $aktor->id_employee === (int) $currentEmployee->id) {
                            if (EventInvolvementHelper::isOwnEvent($p->tanggalPelaksanaanKegiatanFrekuensi, $currentEmployee->id)) {
                                $userOwnCount++;
                            } else {
                                $userOtherCount++;
                            }
                        }
                    }
                }
            }

            if (($userOwnCount + $userOtherCount) > 0) {
                $userSummary = [
                    'nama'         => $currentEmployee->nama,
                    'total'        => $userOwnCount + $userOtherCount,
                    'own_events'   => $userOwnCount,
                    'other_events' => $userOtherCount,
                ];
            }
        }

        return [
            'type'        => 'keterlibatan_panitia',
            'title'       => 'Rincian Keterlibatan SDM & Panitia Kegiatan',
            'description' => 'Pemantauan alokasi penugasan panitia guru & karyawan dalam pelaksanaan program kerja.',
            'kpis'        => [
                [
                    'label' => 'Total Penugasan Panitia',
                    'value' => $totalPenugasan . ' Penugasan',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Event Sendiri (PIC)',
                    'value' => $totalOwnEvents . ' Penugasan',
                    'color' => 'success',
                ],
                [
                    'label' => 'Event Rekan (Panitia)',
                    'value' => $totalOtherEvents . ' Penugasan',
                    'color' => 'info',
                ],
                [
                    'label' => 'Pegawai Terlibat (Unik)',
                    'value' => $totalPegawaiUnik . ' Pegawai',
                    'color' => 'success',
                ],
                [
                    'label' => 'Rata-rata Beban Panitia',
                    'value' => $avgPenugasan . ' Event / Pegawai',
                    'color' => $avgPenugasan > 4 ? 'danger' : 'info',
                ],
            ],
            'user_summary'  => $userSummary,
            'top_employees' => array_slice($employeeInvolvement, 0, 10),
            'panitia_list'  => array_slice($panitiaList, 0, 25),
        ];
    }

    /**
     * Fallback structure untuk kunci yang tidak terdaftar.
     */
    protected static function getFallbackDetail(string $key, array $filters): array
    {
        return [
            'type'        => 'unknown',
            'title'       => 'Informasi Metrik Monitoring',
            'description' => "Rincian untuk kunci '{$key}' sedang disiapkan.",
            'kpis'        => [
                [
                    'label' => 'Status',
                    'value' => 'Data Siap',
                    'color' => 'gray',
                ],
            ],
        ];
    }

    protected static function safeUrl(callable $callback): ?string
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            return null;
        }
    }
}

