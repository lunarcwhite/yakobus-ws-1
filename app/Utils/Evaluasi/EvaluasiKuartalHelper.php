<?php

namespace App\Utils\Evaluasi;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\ApprovalProposal;
use App\Models\KegiatanOutputKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\OutputOutcome;
use App\Models\QuartalDate;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\SasaranPesertaEventFrekuensi;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use App\Models\User;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EvaluasiKuartalHelper
{
    /**
     * Mengecek apakah user memiliki hak akses global lintas unit.
     * Sesuai QueryUtils: PLH (Executive Director), SUPER_ADMIN, KEUANGAN, YAYASAN.
     */
    public static function isGlobalExecutiveUser(?User $user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        return $user->hasActiveRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN']);
    }

    /**
     * Mendapatkan daftar ID organisasi yang diizinkan untuk user saat ini.
     * Mengembalikan null jika user adalah global executive (bebas melihat semua unit).
     *
     * @return array<int>|null
     */
    public static function resolveAllowedOrgIds(?User $user = null): ?array
    {
        $user = $user ?? Auth::user();
        if (!$user || self::isGlobalExecutiveUser($user)) {
            return null;
        }

        $simulatedOrgId = session('simulated_org_id');
        if ($simulatedOrgId) {
            return [(int) $simulatedOrgId];
        }

        $ids = $user->organizationIds();
        if (!empty($ids)) {
            return array_values(array_unique(array_map('intval', $ids)));
        }

        $single = $user->organizationId();
        if ($single) {
            return [(int) $single];
        }

        return [];
    }

    /**
     * Mendapatkan rentang tanggal untuk kuartal tertentu.
     */
    public static function getQuartalPeriod(string $quartal = 'Q1', ?int $tpId = null): array
    {
        $tpId ??= TahunPelajaran::currentId();
        $qRow = QuartalDate::where('id_tahun_pelajaran', $tpId)
            ->where('nama_quartal', strtoupper($quartal))
            ->first();

        if ($qRow) {
            return [
                'start' => $qRow->tanggal_mulai,
                'end' => $qRow->tanggal_selesai,
                'label' => $qRow->nama_quartal . ' (' . Carbon::parse($qRow->tanggal_mulai)->format('d M') . ' - ' . Carbon::parse($qRow->tanggal_selesai)->format('d M Y') . ')',
                'name' => $qRow->nama_quartal,
            ];
        }

        // Fallback default kalender akademik tahunan jika ALL atau tidak ditemukan
        if (strtoupper($quartal) === 'ALL') {
            $first = QuartalDate::where('id_tahun_pelajaran', $tpId)->orderBy('tanggal_mulai')->first();
            $last = QuartalDate::where('id_tahun_pelajaran', $tpId)->orderBy('tanggal_selesai', 'desc')->first();
            return [
                'start' => $first?->tanggal_mulai ?? '2026-07-01',
                'end' => $last?->tanggal_selesai ?? '2027-06-30',
                'label' => 'Semua Kuartal (1 Tahun Pelajaran Penuh)',
                'name' => 'ALL',
            ];
        }

        return [
            'start' => '2026-07-01',
            'end' => '2026-09-30',
            'label' => 'Kuartal 1 (01 Jul - 30 Sep 2026)',
            'name' => 'Q1',
        ];
    }

    /**
     * Menghitung 5 metrik ringkasan eksekutif dengan pengawalan ACL QueryUtils.
     */
    public static function getSummaryMetrics(string $quartal = 'Q1', array|int|null $orgId = null, ?int $tpId = null, ?User $user = null, bool $budgetedOnly = false): array
    {
        $user = $user ?? Auth::user();
        $allowedOrgIds = self::resolveAllowedOrgIds($user);

        $targetOrgIds = is_array($orgId)
            ? array_values(array_filter(array_map('intval', $orgId)))
            : ($orgId && $orgId > 0 ? [(int) $orgId] : []);

        // Jika user dibatasi unit tertentu, pastikan targetOrgIds dikawal ke unit yang diizinkan
        if ($allowedOrgIds !== null) {
            if (!empty($targetOrgIds)) {
                $targetOrgIds = array_values(array_intersect($targetOrgIds, $allowedOrgIds));
            } else {
                $targetOrgIds = $allowedOrgIds;
            }
        }

        $period = self::getQuartalPeriod($quartal, $tpId);
        $start = $period['start'];
        $end = $period['end'];
        $now = now();

        $eventsQuery = TanggalPelaksanaanKegiatan::query()
            ->whereBetween('tanggal_mulai_kegiatan', [$start, $end]);

        if (!empty($targetOrgIds)) {
            $eventsQuery->whereHas('programKerja', fn($q) => $q->whereIn('id_organization', $targetOrgIds));
        } elseif ($allowedOrgIds !== null) {
            if (!empty($allowedOrgIds)) {
                $eventsQuery->whereHas('programKerja', fn($q) => $q->whereIn('id_organization', $allowedOrgIds));
            } else {
                $eventsQuery->whereRaw('1 = 0');
            }
        }

        if ($user) {
            QueryUtils::applyAccessControl($eventsQuery, 'programKerja');
        }

        $events = $eventsQuery->with([
            'approvalProposal',
            'tanggalFrekuensiPelaksanaanProject.pengajuanPencairanAnggaran',
            'pengajuanPencairanAnggaran',
            'programKerja.organization',
        ])->get();

        if ($budgetedOnly) {
            $events = $events->filter(fn ($event) => BudgetPhaseCalculator::getDesignBudget($event, excludeBos: false) > 0
                || BudgetPhaseCalculator::getPlanningBudget($event, excludeBos: false) > 0);
        }

        $eventIds = $events->pluck('id')->toArray();
        $totalEvents = $events->count();

        // 1. PROPOSAL
        $propTotal = 0;
        $propMore2W = 0;
        $propLess2W = 0;
        $propAfter = 0;
        $propUnsubmittedBudget = 0;
        $propNoProposalFree = 0;

        foreach ($events as $ev) {
            $p = $ev->approvalProposal;
            $design = BudgetPhaseCalculator::getDesignBudget($ev, excludeBos: false);
            $plan = BudgetPhaseCalculator::getPlanningBudget($ev, excludeBos: false);
            $isBudgeted = ($design > 0 || $plan > 0);

            if ($p) {
                $propTotal++;

                $sub = $p->stamp_diajukan_ke_kepala_unit ? Carbon::parse($p->stamp_diajukan_ke_kepala_unit) : Carbon::parse($p->created_at);
                $evStart = Carbon::parse($ev->tanggal_mulai_kegiatan)->startOfDay();
                $diff = Carbon::parse($sub)->startOfDay()->diffInDays($evStart, false);

                if ($diff > 14) {
                    $propMore2W++;
                } elseif ($diff >= 0) {
                    $propLess2W++;
                } else {
                    $propAfter++;
                }
            } else {
                if ($isBudgeted) {
                    $propUnsubmittedBudget++;
                } else {
                    $propNoProposalFree++;
                }
            }
        }

        // 2. BUDGET
        $budgetEvents = 0;
        $budgetTetap = 0;
        $budgetTambah = 0;
        $budgetKurang = 0;
        $budgetZero = 0;

        foreach ($events as $ev) {
            $design = BudgetPhaseCalculator::getDesignBudget($ev, excludeBos: false);
            $plan = BudgetPhaseCalculator::getPlanningBudget($ev, excludeBos: false);
            if ($design == 0 && $plan == 0) {
                $budgetZero++;
                continue;
            }

            $budgetEvents++;
            $diff = $plan - $design;
            if (abs($diff) < 0.01) {
                $budgetTetap++;
            } elseif ($diff > 0) {
                $budgetTambah++;
            } else {
                $budgetKurang++;
            }
        }

        // 3. CAPAIAN BERBASIS OUTPUT
        $allFreqs = TanggalFrekuensiPelaksanaanProject::whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
            ->with(['rincianPeserta', 'sasaranPeserta', 'outputKunciFrekuensiKegiatan'])
            ->get();

        // Sumber perhitungan HANYA dari frekuensi/event yang telah berstatus submit pelaksanaan
        $submittedFreqs = $allFreqs->filter(function ($freq) {
            return !empty($freq->pelaksanaan_submitted_at) || !empty($freq->lpj_submitted_at);
        });

        $submittedFreqIds = $submittedFreqs->pluck('id')->toArray();
        $submittedEventIds = $submittedFreqs->pluck('id_tanggal_pelaksanaan_kegiatan')->unique()->values()->toArray();
        $submittedEventsCount = count($submittedEventIds);

        // A. Output yang Dihapus (Hanya dari event yang sudah submit pelaksanaan)
        $activeOutputs = KegiatanOutputKunci::whereIn('id_tgl_event', $submittedEventIds)->get();
        $activeOutputsCount = $activeOutputs->count();

        $deletedOutputCount = 0;
        $deletedOutputsList = [];
        if (!empty($submittedEventIds)) {
            $deletedLogs = DB::table('activity_log')
                ->where('subject_type', KegiatanOutputKunci::class)
                ->where('event', 'deleted')
                ->get();

            foreach ($deletedLogs as $dl) {
                $props = json_decode($dl->properties, true);
                $old = $props['old'] ?? $props['attributes'] ?? [];
                $evLogId = $old['Tgl Event'] ?? $old['id_tgl_event'] ?? null;
                if ($evLogId && in_array((int) $evLogId, $submittedEventIds)) {
                    $deletedOutputCount++;
                    $evObj = $events->firstWhere('id', (int) $evLogId);
                    $outputName = trim($old['Output Outcome'] ?? $old['output_outcome'] ?? $old['Output Kunci'] ?? $old['output_kunci'] ?? '');
                    if ($outputName === '' && !empty($old['id_output_outcome'])) {
                        $outputName = OutputOutcome::find($old['id_output_outcome'])?->output_kunci ?? '';
                    }
                    if ($outputName === '') {
                        $outputName = 'Output #' . ($old['Id'] ?? $dl->subject_id ?? 'Unknown');
                    }
                    $deletedOutputsList[] = [
                        'nama_output' => $outputName,
                        'nama_kegiatan' => $evObj?->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                        'unit' => $evObj?->programKerja?->organization?->nama_organization ?? 'N/A',
                        'target' => $old['Target'] ?? $old['target'] ?? null,
                    ];
                }
            }
        }
        $totalRegisteredOutputs = $activeOutputsCount + $deletedOutputCount;
        $pctDeleted = $totalRegisteredOutputs > 0 ? round(($deletedOutputCount / $totalRegisteredOutputs) * 100, 1) : 0.0;

        $deletedSummary = [];
        foreach ($deletedOutputsList as $del) {
            $key = $del['nama_output'] . '|' . $del['nama_kegiatan'];
            if (!isset($deletedSummary[$key])) {
                $deletedSummary[$key] = [
                    'nama_output' => $del['nama_output'],
                    'nama_kegiatan' => $del['nama_kegiatan'],
                    'unit' => $del['unit'],
                    'count' => 0,
                ];
            }
            $deletedSummary[$key]['count']++;
        }

        // B. Output Tersubmit Tanpa Dokumen Luaran (Khusus frekuensi yang telah submit pelaksanaan)
        $pelaksanaanOutputs = OutputKunciFrekuensiKegiatan::whereIn('id_tgl_frekuensi', $submittedFreqIds)->get();
        $totalOutputs = $pelaksanaanOutputs->count();
        $unattachedOutputsCount = $pelaksanaanOutputs->filter(fn($o) => empty($o->attachment))->count();
        $attachedOutputsCount = $totalOutputs - $unattachedOutputsCount;
        $pctUnattached = $totalOutputs > 0 ? round(($unattachedOutputsCount / $totalOutputs) * 100, 1) : 0.0;

        // C. % Kehadiran Peserta (Hybrid: RincianPeserta, fallback ke SasaranPeserta - khusus frekuensi submit pelaksanaan)
        $totalTargetPeserta = 0;
        $totalHadirPeserta = 0;

        foreach ($submittedFreqs as $f) {
            $pesertas = $f->rincianPeserta;
            if ($pesertas && $pesertas->isNotEmpty()) {
                $totalTargetPeserta += $pesertas->count();
                $totalHadirPeserta += $pesertas->where('kehadiran', 1)->count();
            } else {
                $sasarans = $f->sasaranPeserta;
                if ($sasarans && $sasarans->isNotEmpty()) {
                    $totalTargetPeserta += (int) $sasarans->sum('jumlah_peserta');
                    $totalHadirPeserta += (int) $sasarans->sum(fn($s) => $s->realisasi_peserta ?? 0);
                }
            }
        }
        $pctKehadiran = $totalTargetPeserta > 0 ? round(($totalHadirPeserta / $totalTargetPeserta) * 100, 1) : 0.0;

        // 4. LINIMASA
        $tasks = LinimasaProgramKerja::whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)->get();
        $tasksTotal = $tasks->count();
        $tasksDone = 0;
        $tasksOnTime = 0;
        $tasksLate = 0;
        $tasksOverdue = 0;
        $tasksOngoing = 0;

        foreach ($tasks as $t) {
            $target = $t->rencana_selesai ? Carbon::parse($t->rencana_selesai)->endOfDay() : null;
            $actual = $t->aktual_selesai ? Carbon::parse($t->aktual_selesai) : null;
            if ($t->status == 1) {
                $tasksDone++;
                if ($target && $actual && $actual->startOfDay()->lte($target->startOfDay())) {
                    $tasksOnTime++;
                } else {
                    $tasksLate++;
                }
            } else {
                if ($target && $now->gt($target)) {
                    $tasksOverdue++;
                } else {
                    $tasksOngoing++;
                }
            }
        }

        // 5. LPJ (Hanya event selesai yang mengajukan pencairan anggaran, atau telah submit LPJ)
        $lpjEndedEvents = 0;
        $lpjOnTime = 0;
        $lpjLateSubmitted = 0;
        $lpjOverdueUnsubmitted = 0;
        $lpjWithin30 = 0;

        foreach ($events as $ev) {
            $freks = $ev->tanggalFrekuensiPelaksanaanProject;
            $lastEndDate = $freks->max('tanggal_selesai') ?? $ev->tanggal_selesai_kegiatan;
            if (!$lastEndDate || $lastEndDate > $end) continue;

            $endEv = Carbon::parse($lastEndDate)->endOfDay();
            if ($now->lte($endEv)) continue; // Belum selesai

            $sub = $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at');
            if (!$sub && method_exists($ev, 'approvalLpj')) {
                $sub = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
            }
            $isLpjSubmitted = !empty($sub);

            $validPencairan = self::getValidPencairanForEvent($ev);
            $hasPencairan = $validPencairan->isNotEmpty();

            // Sesuai prinsip bisnis: Hanya event yang mengajukan pencairan anggaran (Diajukan/Disetujui Keuangan)
            // yang wajib ditagih LPJ-nya, atau event yang telah secara nyata menyerahkan LPJ.
            if (!$hasPencairan && !$isLpjSubmitted) {
                continue;
            }

            $lpjEndedEvents++;
            $deadline = $endEv->copy()->addDays(30)->endOfDay();

            if ($sub) {
                if (Carbon::parse($sub)->lte($deadline)) {
                    $lpjOnTime++;
                } else {
                    $lpjLateSubmitted++;
                }
            } else {
                if ($now->gt($deadline)) {
                    $lpjOverdueUnsubmitted++;
                } else {
                    $lpjWithin30++;
                }
            }
        }

        $totalSubmittedLpj = $lpjOnTime + $lpjLateSubmitted;
        $totalDueLpj = $lpjOnTime + $lpjLateSubmitted + $lpjOverdueUnsubmitted;

        return [
            'period' => $period,
            'total_events' => $totalEvents,
            'proposals' => [
                'total' => $propTotal,
                'total_events' => $totalEvents,
                'more_than_2_weeks' => $propMore2W,
                'less_than_2_weeks' => $propLess2W,
                'after_event' => $propAfter,
                'unsubmitted_budget' => $propUnsubmittedBudget,
                'no_proposal_free' => $propNoProposalFree,
                'pct_more_than_2_weeks' => $propTotal > 0 ? round(($propMore2W / $propTotal) * 100, 1) : 0,
                'pct_less_than_2_weeks' => $propTotal > 0 ? round(($propLess2W / $propTotal) * 100, 1) : 0,
                'pct_after_event' => $propTotal > 0 ? round(($propAfter / $propTotal) * 100, 1) : 0,
            ],
            'budgets' => [
                'total_events' => $budgetEvents,
                'total_registered_events' => $totalEvents,
                'unchanged' => $budgetTetap,
                'increased' => $budgetTambah,
                'decreased' => $budgetKurang,
                'zero_budget' => $budgetZero,
                'pct_unchanged' => $budgetEvents > 0 ? round(($budgetTetap / $budgetEvents) * 100, 1) : 0,
                'pct_increased' => $budgetEvents > 0 ? round(($budgetTambah / $budgetEvents) * 100, 1) : 0,
                'pct_decreased' => $budgetEvents > 0 ? round(($budgetKurang / $budgetEvents) * 100, 1) : 0,
            ],
            'outputs' => [
                'pct_kehadiran' => $pctKehadiran,
                'total_target_peserta' => $totalTargetPeserta,
                'total_hadir_peserta' => $totalHadirPeserta,
                'pct_unattached' => $pctUnattached,
                'total_lpj_outputs' => $totalOutputs,
                'unattached_outputs' => $unattachedOutputsCount,
                'attached_outputs' => $attachedOutputsCount,
                'lpj_event_count' => $submittedEventsCount,
                'submitted_events_count' => $submittedEventsCount,
                'submitted_freqs_count' => $submittedFreqs->count(),
                'pct_deleted' => $pctDeleted,
                'deleted_count' => $deletedOutputCount,
                'deleted_items' => $deletedOutputsList,
                'deleted_items_summary' => array_values($deletedSummary),
                'active_outputs' => $activeOutputsCount,
                'total_registered_outputs' => $totalRegisteredOutputs,
                // Backward compatibility keys
                'total_design' => $totalRegisteredOutputs,
                'used_design' => $activeOutputsCount,
                'unused_design' => $deletedOutputCount,
                'custom_outputs' => $unattachedOutputsCount,
                'pct_used' => $pctKehadiran,
                'pct_unused' => $pctUnattached,
            ],
            'linimasa' => [
                'total_tasks' => $tasksTotal,
                'completed_tasks' => $tasksDone,
                'completed_on_time' => $tasksOnTime,
                'completed_late' => $tasksLate,
                'overdue_tasks' => $tasksOverdue,
                'ongoing_tasks' => $tasksOngoing,
                'pct_on_time' => $tasksDone > 0 ? round(($tasksOnTime / $tasksDone) * 100, 1) : 0,
                'pct_late_overall' => $tasksTotal > 0 ? round((($tasksLate + $tasksOverdue) / $tasksTotal) * 100, 1) : 0,
            ],
            'lpj' => [
                'total_ended' => $lpjEndedEvents,
                'submitted_total' => $totalSubmittedLpj,
                'submitted_on_time' => $lpjOnTime,
                'submitted_late' => $lpjLateSubmitted,
                'overdue_unsubmitted' => $lpjOverdueUnsubmitted,
                'ongoing_within_30' => $lpjWithin30,
                'pct_on_time_submitted' => $totalSubmittedLpj > 0 ? round(($lpjOnTime / $totalSubmittedLpj) * 100, 1) : 0,
                'pct_on_time_due' => $totalDueLpj > 0 ? round(($lpjOnTime / $totalDueLpj) * 100, 1) : 0,
            ],
        ];
    }

    /**
     * Mendapatkan daftar pengajuan pencairan anggaran yang sah (diajukan ke keuangan atau telah disetujui).
     */
    public static function getValidPencairanForEvent(TanggalPelaksanaanKegiatan $ev): Collection
    {
        $direct = $ev->relationLoaded('pengajuanPencairanAnggaran')
            ? $ev->pengajuanPencairanAnggaran
            : $ev->pengajuanPencairanAnggaran()->get();

        $fromFreqs = collect();
        if ($ev->relationLoaded('tanggalFrekuensiPelaksanaanProject')) {
            $fromFreqs = $ev->tanggalFrekuensiPelaksanaanProject->flatMap(function ($f) {
                return $f->relationLoaded('pengajuanPencairanAnggaran')
                    ? $f->pengajuanPencairanAnggaran
                    : $f->pengajuanPencairanAnggaran()->get();
            });
        } else {
            $fromFreqs = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $ev->id)
                ->with('pengajuanPencairanAnggaran')
                ->get()
                ->flatMap(fn($f) => $f->pengajuanPencairanAnggaran ?? collect());
        }

        $all = ($direct ?? collect())->concat($fromFreqs)->unique('id');

        return $all->filter(function ($p) {
            $st = $p->status_approval instanceof StatusApprovalPencairanAnggaran
                ? $p->status_approval->value
                : (int) $p->status_approval;

            return in_array($st, [
                StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
                StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
            ], true);
        })->values();
    }

    /**
     * Helper aman untuk menghasilkan URL tanpa melempar exception bila route tidak terdefinisi/gagal.
     */
    public static function safeUrl(\Closure $callback): ?string
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Mengambil data audit drill-down transparan untuk modal scorecard.
     */
    public static function getDrillDownData(
        string $pillar,
        string $filterType = 'all',
        string $quartal = 'Q1',
        array|int|null $orgId = null,
        ?int $tpId = null,
        ?User $user = null,
        bool $budgetedOnly = false
    ): array {
        $user = $user ?? Auth::user();
        $allowedOrgIds = self::resolveAllowedOrgIds($user);

        $targetOrgIds = is_array($orgId)
            ? array_values(array_filter(array_map('intval', $orgId)))
            : ($orgId && $orgId > 0 ? [(int) $orgId] : []);

        if ($allowedOrgIds !== null) {
            if (!empty($targetOrgIds)) {
                $targetOrgIds = array_values(array_intersect($targetOrgIds, $allowedOrgIds));
            } else {
                $targetOrgIds = $allowedOrgIds;
            }
        }

        $period = self::getQuartalPeriod($quartal, $tpId);
        $start = $period['start'];
        $end = $period['end'];
        $now = now();

        $eventsQuery = TanggalPelaksanaanKegiatan::query()
            ->whereBetween('tanggal_mulai_kegiatan', [$start, $end]);

        if (!empty($targetOrgIds)) {
            $eventsQuery->whereHas('programKerja', fn($q) => $q->whereIn('id_organization', $targetOrgIds));
        } elseif ($allowedOrgIds !== null) {
            if (!empty($allowedOrgIds)) {
                $eventsQuery->whereHas('programKerja', fn($q) => $q->whereIn('id_organization', $allowedOrgIds));
            } else {
                $eventsQuery->whereRaw('1 = 0');
            }
        }

        if ($user) {
            QueryUtils::applyAccessControl($eventsQuery, 'programKerja');
        }

        $events = $eventsQuery->with([
            'approvalProposal',
            'tanggalFrekuensiPelaksanaanProject.pengajuanPencairanAnggaran',
            'pengajuanPencairanAnggaran',
            'programKerja.organization',
        ])->get();

        if ($budgetedOnly) {
            $events = $events->filter(fn ($event) => BudgetPhaseCalculator::getDesignBudget($event, excludeBos: false) > 0
                || BudgetPhaseCalculator::getPlanningBudget($event, excludeBos: false) > 0);
        }

        $eventIds = $events->pluck('id')->toArray();

        $result = [
            'pillar' => $pillar,
            'title' => '',
            'subheading' => '',
            'period_label' => $period['label'],
            'source_info' => [],
            'filter_tabs' => [],
            'active_filter' => $filterType,
            'stats' => [],
            'items' => [],
        ];

        switch ($pillar) {
            case 'proposal':
                $result['title'] = 'Audit Pengajuan Proposal & Kepatuhan Pencairan Anggaran';
                $result['subheading'] = 'Transparansi selisih tanggal pengajuan proposal terhadap tanggal mulai pelaksanaan event serta verifikasi kewajiban proposal untuk event beranggaran.';
                $result['source_info'] = [
                    'tabel' => 'approval_proposal, tanggal_pelaksanaan_kegiatan, anggaran_program_kerja',
                    'kolom' => 'approval_proposal.stamp_diajukan_ke_kepala_unit, tanggal_mulai_kegiatan, nominal anggaran',
                    'rumus' => 'Kepatuhan: >14 Hari (Tepat Waktu), ≤14 Hari (Mepet), Pasca-Event Dimulai (Terlambat). Kewajiban: Seluruh event yang memiliki anggaran WAJIB mengajukan proposal agar pagu dana dapat dicairkan.',
                ];

                $items = [];
                $cntMore = 0; $cntLess = 0; $cntAfter = 0;
                $cntUnsubmittedBudget = 0;
                $cntNoProposalFree = 0;

                foreach ($events as $ev) {
                    $p = $ev->approvalProposal;
                    $design = BudgetPhaseCalculator::getDesignBudget($ev, excludeBos: false);
                    $plan = BudgetPhaseCalculator::getPlanningBudget($ev, excludeBos: false);
                    $effectiveBudget = $plan > 0 ? $plan : $design;
                    $isBudgeted = ($design > 0 || $plan > 0);

                    $freks = $ev->tanggalFrekuensiPelaksanaanProject;
                    $lpjSubmitted = $freks ? $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at') : null;
                    if (!$lpjSubmitted && method_exists($ev, 'approvalLpj')) {
                        $lpjSubmitted = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
                    }
                    $isLpjSubmitted = !empty($lpjSubmitted);

                    $eventUrl = self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id]));
                    $prokerUrl = $ev->id_program_kerja ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                    $unitUrl = $ev->programKerja?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                    if ($p) {
                        $sub = $p->stamp_diajukan_ke_kepala_unit ? Carbon::parse($p->stamp_diajukan_ke_kepala_unit) : Carbon::parse($p->created_at);
                        $evStart = Carbon::parse($ev->tanggal_mulai_kegiatan)->startOfDay();
                        $diff = Carbon::parse($sub)->startOfDay()->diffInDays($evStart, false);

                        if ($diff > 14) {
                            $type = 'more_than_2_weeks';
                            $statusLabel = '> 2 Minggu Sebelum Event';
                            $statusColor = 'success';
                            $auditReason = "Diajukan {$diff} hari sebelum acara dimulai. Memenuhi batas kepatuhan perencanaan (> 14 hari).";
                            $cntMore++;
                        } elseif ($diff >= 0) {
                            $type = 'less_than_2_weeks';
                            $statusLabel = '≤ 2 Minggu (Mepet)';
                            $statusColor = 'warning';
                            $auditReason = "Diajukan {$diff} hari sebelum acara dimulai. Tergolong mepet (≤ 14 hari), perlu atensi percepatan pengusulan.";
                            $cntLess++;
                        } else {
                            $type = 'after_event';
                            $absDiff = abs($diff);
                            $statusLabel = 'Pasca-Event Dimulai ⚠️';
                            $statusColor = 'danger';
                            $auditReason = "Event dimulai {$evStart->format('d M Y')}, namun proposal baru diajukan {$sub->format('d M Y')} (terlambat {$absDiff} hari setelah acara berjalan).";
                            $cntAfter++;
                        }

                        $proposalUrl = $p->id ? self::safeUrl(fn() => \App\Filament\Resources\ApprovalProposals\ApprovalProposalResource::getUrl('view', ['record' => $p->id])) : null;

                        $items[] = [
                            'type' => $type,
                            'is_submitted' => true,
                            'is_budgeted' => $isBudgeted,
                            'is_lpj_submitted' => (bool) $isLpjSubmitted,
                            'nama_kegiatan' => $ev->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                            'nama_proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                            'unit' => $ev->programKerja?->organization?->nama_organization ?? 'N/A',
                            'tgl_event' => Carbon::parse($ev->tanggal_mulai_kegiatan)->format('d M Y'),
                            'pagu_info' => $effectiveBudget > 0 ? 'Rp ' . number_format($effectiveBudget, 0, ',', '.') : 'Rp 0 (Non-Biaya)',
                            'tgl_submit' => $sub->format('d M Y H:i'),
                            'diff_text' => $diff >= 0 ? "H-{$diff} hari" : "H+{$absDiff} hari (terlambat)",
                            'status_label' => $statusLabel,
                            'status_color' => $statusColor,
                            'audit_reason' => $auditReason,
                            'url' => $proposalUrl ?? $eventUrl ?? $prokerUrl,
                            'event_url' => $eventUrl,
                            'proker_url' => $prokerUrl,
                            'proposal_url' => $proposalUrl,
                            'unit_url' => $unitUrl,
                            'action_label' => 'Lihat Proposal',
                        ];
                    } else {
                        if ($isBudgeted) {
                            $type = 'unsubmitted_budget';
                            $cntUnsubmittedBudget++;
                            $statusLabel = 'Belum Diajukan (Wajib Dana) ⚠️';
                            $statusColor = 'danger';
                            $auditReason = "Event memiliki pagu anggaran Rp " . number_format($effectiveBudget, 0, ',', '.') . ". Sesuai aturan yayasan, WAJIB mengajukan proposal agar dana dapat dicairkan ke Keuangan. Proposal belum diajukan oleh PIC ke sistem.";
                            $diffText = 'Tertahan (Butuh Proposal)';
                        } else {
                            $type = 'no_proposal_free';
                            $cntNoProposalFree++;
                            $statusLabel = 'Kegiatan Non-Biaya (Rp 0)';
                            $statusColor = 'muted';
                            $auditReason = "Kegiatan rutin/internal tanpa alokasi anggaran (Rp 0). Tidak memerlukan proses pencairan dana yayasan.";
                            $diffText = 'Tanpa Dana';
                        }

                        $items[] = [
                            'type' => $type,
                            'is_submitted' => false,
                            'is_budgeted' => $isBudgeted,
                            'is_lpj_submitted' => (bool) $isLpjSubmitted,
                            'nama_kegiatan' => $ev->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                            'nama_proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                            'unit' => $ev->programKerja?->organization?->nama_organization ?? 'N/A',
                            'tgl_event' => Carbon::parse($ev->tanggal_mulai_kegiatan)->format('d M Y'),
                            'pagu_info' => $effectiveBudget > 0 ? 'Rp ' . number_format($effectiveBudget, 0, ',', '.') : 'Rp 0',
                            'tgl_submit' => 'Belum Diajukan',
                            'diff_text' => $diffText,
                            'status_label' => $statusLabel,
                            'status_color' => $statusColor,
                            'audit_reason' => $auditReason,
                            'url' => $eventUrl ?? $prokerUrl,
                            'event_url' => $eventUrl,
                            'proker_url' => $prokerUrl,
                            'proposal_url' => null,
                            'unit_url' => $unitUrl,
                            'action_label' => 'Lihat Event',
                        ];
                    }
                }

                $cntSubmitted = $cntMore + $cntLess + $cntAfter;
                $totalEvCount = count($items);

                $result['filter_tabs'] = [
                    'all' => "Semua Event ({$totalEvCount})",
                    'submitted' => "Proposal Diajukan ({$cntSubmitted})",
                    'more_than_2_weeks' => "> 2 Minggu ({$cntMore})",
                    'less_than_2_weeks' => "≤ 2 Minggu ({$cntLess})",
                    'after_event' => "Pasca-Event ({$cntAfter})",
                    'unsubmitted_budget' => "⚠️ Wajib Proposal (Belum Ada) ({$cntUnsubmittedBudget})",
                    'no_proposal_free' => "⚪ Kegiatan Non-Biaya ({$cntNoProposalFree})",
                ];

                $result['stats'] = [
                    'Total Event' => $totalEvCount,
                    'Proposal Diajukan' => $cntSubmitted,
                    '> 2 Minggu (Tepat)' => $cntMore,
                    '≤ 2 Minggu (Mepet)' => $cntLess,
                    'Pasca-Event' => $cntAfter,
                    'Wajib Proposal (Belum Ada) ⚠️' => $cntUnsubmittedBudget,
                    'Kegiatan Non-Biaya' => $cntNoProposalFree,
                ];
                $result['items'] = $items;
                break;

            case 'budget':
                $result['title'] = 'Audit Stabilitas Pagu Anggaran (Planning vs Desain)';
                $result['subheading'] = 'Penelusuran deviasi pagu anggaran antara fase desain awal yayasan dan fase perencanaan berjalan.';
                $result['source_info'] = [
                    'tabel' => 'anggaran_program_kerja (Desain) vs update_anggaran_program_kerja (Perencanaan)',
                    'kolom' => 'total_budget_line per fase pelaksanaan',
                    'rumus' => 'Selisih = Budget Perencanaan - Budget Desain. Kategori: Tetap (Selisih Rp 0), Menambah (Planning > Desain), Memangkas (Planning < Desain), Non-Anggaran (Biaya Rp 0).',
                ];

                $items = [];
                $cntTetap = 0; $cntTambah = 0; $cntKurang = 0; $cntZero = 0;

                foreach ($events as $ev) {
                    $design = BudgetPhaseCalculator::getDesignBudget($ev, excludeBos: false);
                    $plan = BudgetPhaseCalculator::getPlanningBudget($ev, excludeBos: false);
                    $hasProposal = $ev->approvalProposal !== null;

                    $freks = $ev->tanggalFrekuensiPelaksanaanProject;
                    $lpjSubmitted = $freks ? $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at') : null;
                    if (!$lpjSubmitted && method_exists($ev, 'approvalLpj')) {
                        $lpjSubmitted = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
                    }
                    $isLpjSubmitted = !empty($lpjSubmitted);

                    $eventUrl = self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id]));
                    $prokerUrl = $ev->id_program_kerja ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                    $unitUrl = $ev->programKerja?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                    if ($design == 0 && $plan == 0) {
                        $cntZero++;
                        $items[] = [
                            'type' => 'zero_budget',
                            'is_budgeted' => false,
                            'is_lpj_submitted' => (bool) $isLpjSubmitted,
                            'has_proposal' => $hasProposal,
                            'nama_kegiatan' => $ev->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                            'nama_proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                            'unit' => $ev->programKerja?->organization?->nama_organization ?? 'N/A',
                            'anggaran_desain' => 'Rp 0',
                            'anggaran_perencanaan' => 'Rp 0',
                            'selisih_nominal' => 'Rp 0',
                            'selisih_pct' => '0%',
                            'status_label' => 'Non-Anggaran (Rp 0)',
                            'status_color' => 'muted',
                            'audit_reason' => 'Kegiatan rutin/internal non-anggaran tanpa alokasi pembiayaan yayasan.' . ($hasProposal ? ' (Mengajukan proposal administratif non-dana).' : ''),
                            'url' => $eventUrl ?? $prokerUrl,
                            'event_url' => $eventUrl,
                            'proker_url' => $prokerUrl,
                            'unit_url' => $unitUrl,
                            'action_label' => 'Lihat Event',
                        ];
                        continue;
                    }

                    $diff = $plan - $design;
                    $diffPct = $design > 0 ? round(($diff / $design) * 100, 1) : 0;
                    $proposalWarning = !$hasProposal ? ' ⚠️ Catatan: Event ini belum mengajukan proposal wajib pencairan.' : '';

                    if (abs($diff) < 0.01) {
                        $type = 'unchanged';
                        $statusLabel = 'Pagu Tetap';
                        $statusColor = 'muted';
                        $auditReason = 'Pagu perencanaan konsisten 100% sesuai alokasi desain awal yayasan.' . $proposalWarning;
                        $cntTetap++;
                    } elseif ($diff > 0) {
                        $type = 'increased';
                        $statusLabel = 'Menambah Anggaran ⚠️';
                        $statusColor = 'warning';
                        $auditReason = 'Anggaran perencanaan meningkat Rp ' . number_format($diff, 0, ',', '.') . " (+{$diffPct}%). Memerlukan justifikasi penambahan dana." . $proposalWarning;
                        $cntTambah++;
                    } else {
                        $type = 'decreased';
                        $absDiff = abs($diff);
                        $absPct = abs($diffPct);
                        $statusLabel = 'Memangkas Anggaran';
                        $statusColor = 'warning';
                        $auditReason = 'Anggaran perencanaan dipangkas Rp ' . number_format($absDiff, 0, ',', '.') . " (-{$absPct}%) dari pagu desain awal." . $proposalWarning;
                        $cntKurang++;
                    }

                    $items[] = [
                        'type' => $type,
                        'is_budgeted' => true,
                        'is_lpj_submitted' => (bool) $isLpjSubmitted,
                        'has_proposal' => $hasProposal,
                        'nama_kegiatan' => $ev->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                        'nama_proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                        'unit' => $ev->programKerja?->organization?->nama_organization ?? 'N/A',
                        'anggaran_desain' => 'Rp ' . number_format($design, 0, ',', '.'),
                        'anggaran_perencanaan' => 'Rp ' . number_format($plan, 0, ',', '.'),
                        'selisih_nominal' => ($diff >= 0 ? '+Rp ' : '-Rp ') . number_format(abs($diff), 0, ',', '.'),
                        'selisih_pct' => ($diff >= 0 ? "+{$diffPct}%" : "{$diffPct}%"),
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => $auditReason,
                        'url' => $eventUrl ?? $prokerUrl,
                        'event_url' => $eventUrl,
                        'proker_url' => $prokerUrl,
                        'unit_url' => $unitUrl,
                        'action_label' => 'Lihat Event',
                    ];
                }

                $cntBudgeted = $cntTetap + $cntTambah + $cntKurang;
                $totalEvBudget = count($items);

                $result['filter_tabs'] = [
                    'all' => "Semua Event ({$totalEvBudget})",
                    'budgeted' => "Event Beranggaran ({$cntBudgeted})",
                    'unchanged' => "Pagu Tetap ({$cntTetap})",
                    'increased' => "Menambah Pagu ⚠️ ({$cntTambah})",
                    'decreased' => "Memangkas Pagu ({$cntKurang})",
                    'zero_budget' => "⚪ Non-Anggaran / Rp 0 ({$cntZero})",
                ];

                $result['stats'] = [
                    'Total Event' => $totalEvBudget,
                    'Event Beranggaran' => $cntBudgeted,
                    'Pagu Tetap' => $cntTetap,
                    'Menambah Pagu' => $cntTambah,
                    'Memangkas Pagu' => $cntKurang,
                    'Non-Anggaran (Rp 0)' => $cntZero,
                ];
                $result['items'] = $items;
                break;

            case 'output':
                $result['title'] = 'Audit Capaian Program Berbasis Output & Partisipasi';
                $result['subheading'] = 'Pemeriksaan tingkat kehadiran peserta kegiatan, audit kelengkapan dokumen luaran, serta pelacakan riwayat output khusus untuk event yang telah submit pelaksanaan.';
                $result['source_info'] = [
                    'tabel' => 'tanggal_frekuensi_pelaksanaan_projects (pelaksanaan_submitted_at), rincian_peserta_event_frekuensis, sasaran_peserta_event_frekuensis, output_kunci_frekuensi_kegiatans, activity_log',
                    'kolom' => 'pelaksanaan_submitted_at, kehadiran, realisasi_peserta vs jumlah_peserta, output_kunci_frekuensi_kegiatans.attachment, activity_log.properties',
                    'rumus' => 'Hanya menghitung event/frekuensi yang telah berstatus Submit Pelaksanaan (pelaksanaan_submitted_at tidak kosong). 1. Kehadiran: (Peserta Hadir / Target Peserta) × 100%. 2. Output Tersubmit Tanpa Dokumen Luaran: Output pada event yang telah submit pelaksanaan namun belum mengunggah berkas PDF lampiran luaran (upload file attachment kosong). 3. Output Dihapus: Output kunci yang dihapus tercatat di log audit sistem pada event yang bersangkutan.',
                ];

                $allFreqs = TanggalFrekuensiPelaksanaanProject::whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
                    ->with(['rincianPeserta', 'sasaranPeserta', 'outputKunciFrekuensiKegiatan', 'tanggalPelaksanaanKegiatan.programKerja.organization'])
                    ->get();

                $submittedFreqs = $allFreqs->filter(function ($freq) {
                    return !empty($freq->pelaksanaan_submitted_at) || !empty($freq->lpj_submitted_at);
                });

                $submittedFreqIds = $submittedFreqs->pluck('id')->toArray();
                $submittedEventIds = $submittedFreqs->pluck('id_tanggal_pelaksanaan_kegiatan')->unique()->values()->toArray();
                $submittedEventsCount = count($submittedEventIds);

                $items = [];
                $cntKehadiran = 0;
                $cntUnattached = 0;
                $cntDeleted = 0;
                $totalTargetPeserta = 0;
                $totalHadirPeserta = 0;

                // 1. Data Kehadiran Peserta per Frekuensi Event (Hanya submit pelaksanaan)
                foreach ($submittedFreqs as $f) {
                    $ev = $f->tanggalPelaksanaanKegiatan;
                    $pesertas = $f->rincianPeserta;
                    $targetPeserta = 0;
                    $hadirPeserta = 0;

                    if ($pesertas && $pesertas->isNotEmpty()) {
                        $targetPeserta = $pesertas->count();
                        $hadirPeserta = $pesertas->where('kehadiran', 1)->count();
                    } else {
                        $sasarans = $f->sasaranPeserta;
                        if ($sasarans && $sasarans->isNotEmpty()) {
                            $targetPeserta = (int) $sasarans->sum('jumlah_peserta');
                            $hadirPeserta = (int) $sasarans->sum(fn($s) => $s->realisasi_peserta ?? 0);
                        }
                    }

                    if ($targetPeserta === 0 && $hadirPeserta === 0) {
                        continue;
                    }

                    $totalTargetPeserta += $targetPeserta;
                    $totalHadirPeserta += $hadirPeserta;
                    $pctF = $targetPeserta > 0 ? round(($hadirPeserta / $targetPeserta) * 100, 1) : 0;
                    $cntKehadiran++;

                    $statusLabel = $pctF >= 80 ? "Kehadiran Baik ({$pctF}%)" : ($pctF >= 60 ? "Kehadiran Cukup ({$pctF}%)" : "Kehadiran Rendah ({$pctF}%) ⚠️");
                    $statusColor = $pctF >= 80 ? 'success' : ($pctF >= 60 ? 'warning' : 'danger');
                    $tglDisplay = $f->tanggal_mulai ? Carbon::parse($f->tanggal_mulai)->format('d M Y') : '-';

                    $pelaksanaanBase = $f ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $f->id])) : null;
                    $pelaksanaanUrl = $pelaksanaanBase ? "{$pelaksanaanBase}?relation=kehadiran_peserta" : null;
                    $frekUrl = $f ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $f->id])) : null;
                    $eventUrl = $ev ? self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id])) : null;
                    $prokerUrl = $ev?->id_program_kerja ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                    $unitUrl = $ev?->programKerja?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                    $items[] = [
                        'type' => 'kehadiran',
                        'is_lpj_submitted' => ($f->lpj_submitted_at !== null),
                        'kategori_audit' => 'Kehadiran Peserta',
                        'nama_item' => 'Presensi: ' . ($f->nama_sub_kegiatan ?? $ev?->nama_kegiatan ?? 'Event'),
                        'target_info' => "Target: {$targetPeserta} Peserta",
                        'nama_kegiatan' => $ev?->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                        'nama_proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                        'unit' => $ev?->programKerja?->organization?->nama_organization ?? 'N/A',
                        'realisasi_info' => "Hadir: {$hadirPeserta} / {$targetPeserta} ({$pctF}%)",
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => "Tercatat {$hadirPeserta} peserta hadir dari target {$targetPeserta} orang pada pelaksanaan tanggal {$tglDisplay}.",
                        'url' => $pelaksanaanUrl ?? $frekUrl ?? $eventUrl ?? $prokerUrl,
                        'event_url' => $eventUrl,
                        'frekuensi_url' => $frekUrl,
                        'pelaksanaan_url' => $pelaksanaanUrl,
                        'proker_url' => $prokerUrl,
                        'unit_url' => $unitUrl,
                        'action_label' => 'Lihat Presensi',
                    ];
                }

                // 2. Data Output Tersubmit Pelaksanaan (Tanpa Dokumen vs Lengkap)
                $pelaksanaanOutputs = OutputKunciFrekuensiKegiatan::whereIn('id_tgl_frekuensi', $submittedFreqIds)
                    ->with('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization')
                    ->get();

                foreach ($pelaksanaanOutputs as $lo) {
                    $f = $lo->tanggalFrekuensiPelaksanaanProject;
                    $ev = $f?->tanggalPelaksanaanKegiatan;
                    $isUnattached = empty($lo->attachment);

                    if ($isUnattached) {
                        $cntUnattached++;
                        $statusLabel = 'Tanpa Dokumen Luaran ⚠️';
                        $statusColor = 'danger';
                        $auditReason = "Event ini telah disubmit pelaksanaannya, namun item output ini belum dilengkapi berkas luaran (belum upload file attachment).";
                        $realisasiInfo = 'Belum Upload Attachment ⚠️';
                    } else {
                        $statusLabel = 'Dokumen Terlampir';
                        $statusColor = 'success';
                        $auditReason = "Dokumen luaran output telah diunggah dan terlampir pada dokumen pelaksanaan event.";
                        $realisasiInfo = 'File Attachment Terunggah';
                    }

                    $lpjUrl = $f ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $f->id])) : null;
                    $frekUrl = $f ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $f->id])) : null;
                    $pelaksanaanBase = $f ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $f->id])) : null;
                    $pelaksanaanUrl = $pelaksanaanBase ? "{$pelaksanaanBase}?relation=output_kunci" : null;
                    $eventUrl = $ev ? self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id])) : null;
                    $prokerUrl = $ev?->id_program_kerja ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                    $unitUrl = $ev?->programKerja?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                    $items[] = [
                        'type' => $isUnattached ? 'tanpa_dokumen' : 'berdokumen',
                        'is_lpj_submitted' => ($f?->lpj_submitted_at !== null),
                        'kategori_audit' => 'Dokumen Luaran Output',
                        'nama_item' => $lo->output_kunci ?? $lo->target ?? 'Output Kunci',
                        'target_info' => $lo->target ? "Target: {$lo->target}" : '-',
                        'nama_kegiatan' => $ev?->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                        'nama_proker' => $ev?->programKerja?->nama_program_kerja ?? '-',
                        'unit' => $ev?->programKerja?->organization?->nama_organization ?? 'N/A',
                        'realisasi_info' => $realisasiInfo,
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => $auditReason,
                        'url' => $pelaksanaanUrl ?? $lpjUrl ?? $frekUrl ?? $eventUrl,
                        'event_url' => $eventUrl,
                        'frekuensi_url' => $frekUrl,
                        'pelaksanaan_url' => $pelaksanaanUrl,
                        'lpj_url' => $lpjUrl,
                        'proker_url' => $prokerUrl,
                        'unit_url' => $unitUrl,
                        'action_label' => 'Lihat Output Kunci',
                    ];
                }

                // 3. Data Output yang Dihapus (dari Activity Log, khusus event yang submit pelaksanaan)
                if (!empty($submittedEventIds)) {
                    $deletedLogs = DB::table('activity_log')
                        ->where('subject_type', KegiatanOutputKunci::class)
                        ->where('event', 'deleted')
                        ->get();

                    foreach ($deletedLogs as $dl) {
                        $props = json_decode($dl->properties, true);
                        $old = $props['old'] ?? $props['attributes'] ?? [];
                        $evLogId = $old['Tgl Event'] ?? $old['id_tgl_event'] ?? null;
                        if ($evLogId && in_array((int) $evLogId, $submittedEventIds)) {
                            $cntDeleted++;
                            $evObj = $events->firstWhere('id', (int) $evLogId);
                            $freks = $evObj?->tanggalFrekuensiPelaksanaanProject;
                            $subFrek = $freks?->firstWhere('pelaksanaan_submitted_at', '!=', null) ?? $freks?->first();
                            $isLpjSubmitted = $freks ? $freks->contains(fn($f) => $f->lpj_submitted_at !== null) : false;

                            $pelaksanaanBase = $subFrek ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $subFrek->id])) : null;
                            $pelaksanaanUrl = $pelaksanaanBase ? "{$pelaksanaanBase}?relation=output_kunci" : null;
                            $frekUrl = $subFrek ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $subFrek->id])) : null;
                            $lpjUrl = $subFrek ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $subFrek->id])) : null;
                            $eventUrl = $evObj ? self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $evObj->id])) : null;
                            $prokerUrl = $evObj?->id_program_kerja ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $evObj->id_program_kerja])) : null;
                            $unitUrl = $evObj?->programKerja?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $evObj->programKerja->organization->nama_organization])) : null;

                            $outputName = trim($old['Output Outcome'] ?? $old['output_outcome'] ?? $old['Output Kunci'] ?? $old['output_kunci'] ?? '');
                            if ($outputName === '' && !empty($old['id_output_outcome'])) {
                                $outputName = OutputOutcome::find($old['id_output_outcome'])?->output_kunci ?? '';
                            }
                            if ($outputName === '') {
                                $outputName = 'Output #' . ($old['Id'] ?? $dl->subject_id ?? 'Unknown');
                            }

                            $targetVal = $old['Target'] ?? $old['target'] ?? null;
                            $targetInfo = !empty($targetVal) ? "Target: {$targetVal}" : '-';

                            $items[] = [
                                'type' => 'dihapus',
                                'is_lpj_submitted' => (bool) $isLpjSubmitted,
                                'kategori_audit' => 'Output Dihapus',
                                'nama_item' => $outputName,
                                'target_info' => $targetInfo,
                                'nama_kegiatan' => $evObj?->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                                'nama_proker' => $evObj?->programKerja?->nama_program_kerja ?? '-',
                                'unit' => $evObj?->programKerja?->organization?->nama_organization ?? 'N/A',
                                'realisasi_info' => 'Dihapus dari Perencanaan',
                                'status_label' => 'Dihapus Pasca-Desain ⚠️',
                                'status_color' => 'danger',
                                'audit_reason' => "Terekam penghapusan output '{$outputName}' dari event '{$evObj?->nama_kegiatan}' pada riwayat aktivitas tanggal " . Carbon::parse($dl->created_at)->format('d M Y H:i') . '.',
                                'url' => $pelaksanaanUrl ?? $eventUrl ?? $prokerUrl,
                                'event_url' => $eventUrl,
                                'frekuensi_url' => $frekUrl,
                                'pelaksanaan_url' => $pelaksanaanUrl,
                                'lpj_url' => $lpjUrl,
                                'proker_url' => $prokerUrl,
                                'unit_url' => $unitUrl,
                                'action_label' => $pelaksanaanUrl ? 'Lihat Output Kunci' : 'Lihat Event',
                            ];
                        }
                    }
                }

                $rerataKehadiran = $totalTargetPeserta > 0 ? round(($totalHadirPeserta / $totalTargetPeserta) * 100, 1) : 0;

                $result['filter_tabs'] = [
                    'all' => 'Semua Data (' . count($items) . ')',
                    'tanpa_dokumen' => "⚠️ Output Tanpa Dokumen Luaran ({$cntUnattached})",
                    'kehadiran' => "👥 Kehadiran Peserta ({$cntKehadiran})",
                    'dihapus' => "🗑️ Output Dihapus ({$cntDeleted})",
                ];

                $result['stats'] = [
                    'Total Data Audit' => count($items),
                    'Event Submit Pelaksanaan' => $submittedEventsCount . ' Event',
                    'Rerata Kehadiran' => $rerataKehadiran . '%',
                    'Output Tanpa Dokumen ⚠️' => $cntUnattached,
                    'Output Dihapus ⚠️' => $cntDeleted,
                ];
                $result['items'] = $items;
                break;

            case 'linimasa':
                $result['title'] = 'Audit Kedisiplinan Linimasa Task Checklist';
                $result['subheading'] = 'Penilaian kepatuhan tenggat waktu pengerjaan task linimasa berdasarkan tanggal target vs aktual selesai.';
                $result['source_info'] = [
                    'tabel' => 'linimasa_program_kerjas',
                    'kolom' => 'rencana_selesai (target) vs aktual_selesai (waktu riil) & status',
                    'rumus' => 'Selesai On-Time: status=1 & aktual <= target. Selesai Telat: status=1 & aktual > target. Overdue: status=0 & hari ini > target.',
                ];
                $result['filter_tabs'] = [
                    'all' => 'Semua Task',
                    'on_time' => 'Selesai On-Time',
                    'late' => 'Selesai Terlambat',
                    'overdue' => 'Belum Selesai (Overdue) ⚠️',
                    'ongoing' => 'Sedang Berjalan',
                ];

                $tasks = LinimasaProgramKerja::whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
                    ->with([
                        'tanggalPelaksanaanKegiatan.programKerja.organization',
                        'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
                    ])
                    ->get();

                $items = [];
                $cntOnTime = 0; $cntLate = 0; $cntOverdue = 0; $cntOngoing = 0;

                foreach ($tasks as $t) {
                    $ev = $t->tanggalPelaksanaanKegiatan;
                    $freks = $ev?->tanggalFrekuensiPelaksanaanProject;
                    $lpjSubmitted = $freks ? $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at') : null;
                    if (!$lpjSubmitted && $ev && method_exists($ev, 'approvalLpj')) {
                        $lpjSubmitted = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
                    }
                    $isLpjSubmitted = !empty($lpjSubmitted);

                    $target = $t->rencana_selesai ? Carbon::parse($t->rencana_selesai)->endOfDay() : null;
                    $actual = $t->aktual_selesai ? Carbon::parse($t->aktual_selesai) : null;

                    if ($t->status == 1) {
                        if ($target && $actual && $actual->startOfDay()->lte($target->startOfDay())) {
                            $type = 'on_time';
                            $statusLabel = 'Selesai On-Time';
                            $statusColor = 'success';
                            $auditReason = 'Task diselesaikan tepat waktu sesuai jadwal target (' . $actual->format('d M Y') . ').';
                            $cntOnTime++;
                        } else {
                            $type = 'late';
                            $daysLate = ($target && $actual) ? $target->startOfDay()->diffInDays($actual->startOfDay()) : 0;
                            $statusLabel = 'Selesai Terlambat';
                            $statusColor = 'warning';
                            $auditReason = "Task diselesaikan pada {$actual?->format('d M Y')}, terlambat {$daysLate} hari dari target ({$target?->format('d M Y')}).";
                            $cntLate++;
                        }
                    } else {
                        if ($target && $now->gt($target)) {
                            $type = 'overdue';
                            $overdueDays = $target->startOfDay()->diffInDays($now->startOfDay());
                            $statusLabel = 'Belum Selesai (Overdue) ⚠️';
                            $statusColor = 'danger';
                            $auditReason = "Task belum diselesaikan padahal tenggat ({$target->format('d M Y')}) sudah terlewati {$overdueDays} hari lalu. Perlu tindak lanjut.";
                            $cntOverdue++;
                        } else {
                            $type = 'ongoing';
                            $statusLabel = 'Sedang Berjalan';
                            $statusColor = 'info';
                            $auditReason = 'Task masih dalam rentang masa pengerjaan normal.';
                            $cntOngoing++;
                        }
                    }

                    $eventUrl = $ev ? self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id])) : null;
                    $prokerUrl = $ev?->id_program_kerja ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                    $unitUrl = $ev?->programKerja?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                    $items[] = [
                        'type' => $type,
                        'is_lpj_submitted' => (bool) $isLpjSubmitted,
                        'task_name' => $t->kegiatan ?? 'Task Linimasa',
                        'nama_kegiatan' => $ev?->nama_kegiatan ?? '-',
                        'unit' => $ev?->programKerja?->organization?->nama_organization ?? 'N/A',
                        'target_date' => $target ? $target->format('d M Y') : '-',
                        'actual_date' => $actual ? $actual->format('d M Y') : 'Belum Selesai',
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => $auditReason,
                        'url' => $eventUrl ?? $prokerUrl,
                        'event_url' => $eventUrl,
                        'proker_url' => $prokerUrl,
                        'unit_url' => $unitUrl,
                        'action_label' => 'Lihat Event',
                    ];
                }

                $result['stats'] = [
                    'Total Task' => count($tasks),
                    'Selesai On-Time' => $cntOnTime,
                    'Selesai Telat' => $cntLate,
                    'Overdue (Terlewat)' => $cntOverdue,
                    'Sedang Berjalan' => $cntOngoing,
                ];
                $result['items'] = $items;
                break;

            case 'lpj':
                $result['title'] = 'Audit Kepatuhan Penyelesaian LPJ (Tenggat H+30)';
                $result['subheading'] = 'Pemeriksaan kepatuhan penyerahan Laporan Pertanggungjawaban maksimal 30 hari kalender setelah event berakhir, khusus event yang melakukan pengajuan pencairan anggaran.';
                $result['source_info'] = [
                    'tabel' => 'tanggal_frekuensi_pelaksanaan_projects, tanggal_pelaksanaan_kegiatan, pengajuan_pencairan_anggarans',
                    'kolom' => 'tanggal_selesai, lpj_submitted_at, pengajuan_pencairan_anggarans.status_approval & total_pencairan',
                    'rumus' => 'Hanya mengevaluasi event selesai yang mengajukan pencairan dana (status Diajukan ke Finance atau Approved) atau telah menyerahkan LPJ. Event tanpa pencairan dana tidak ditagih LPJ. Tenggat = Tanggal Selesai Event + 30 Hari Kalender.',
                ];

                $items = [];
                $cntOnTime = 0; $cntLate = 0; $cntOverdue = 0; $cntWithin = 0;

                foreach ($events as $ev) {
                    $freks = $ev->tanggalFrekuensiPelaksanaanProject;
                    $lastEndDate = $freks->max('tanggal_selesai') ?? $ev->tanggal_selesai_kegiatan;
                    if (!$lastEndDate || $lastEndDate > $end) continue;

                    $endEv = Carbon::parse($lastEndDate)->endOfDay();
                    if ($now->lte($endEv)) continue; // Belum selesai

                    $sub = $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at');
                    if (!$sub && method_exists($ev, 'approvalLpj')) {
                        $sub = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
                    }
                    $isLpjSubmitted = !empty($sub);

                    $validPencairan = self::getValidPencairanForEvent($ev);
                    $hasPencairan = $validPencairan->isNotEmpty();

                    // Sesuai prinsip bisnis: Hanya event yang mengajukan pencairan anggaran (Diajukan/Disetujui Keuangan)
                    // yang wajib ditagih LPJ-nya, atau event yang telah secara nyata menyerahkan LPJ.
                    if (!$hasPencairan && !$isLpjSubmitted) {
                        continue;
                    }

                    $deadline = $endEv->copy()->addDays(30)->endOfDay();
                    $totalNominal = (float) $validPencairan->sum('total_pencairan');
                    $pencairanCount = $validPencairan->count();

                    if ($validPencairan->isEmpty()) {
                        $pencairanNominal = '-';
                        $pencairanStatusLabel = 'Tanpa Pencairan (Mandiri)';
                        $pencairanStatusColor = 'muted';
                    } else {
                        $pencairanNominal = 'Rp ' . number_format($totalNominal, 0, ',', '.');
                        $hasSubmittedOnly = $validPencairan->contains(function ($p) {
                            $st = $p->status_approval instanceof StatusApprovalPencairanAnggaran
                                ? $p->status_approval->value
                                : (int) $p->status_approval;
                            return $st === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value;
                        });
                        $hasApproved = $validPencairan->contains(function ($p) {
                            $st = $p->status_approval instanceof StatusApprovalPencairanAnggaran
                                ? $p->status_approval->value
                                : (int) $p->status_approval;
                            return $st === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value;
                        });

                        if ($hasApproved && !$hasSubmittedOnly) {
                            $pencairanStatusLabel = 'Disetujui Keuangan';
                            $pencairanStatusColor = 'success';
                        } elseif ($hasSubmittedOnly && !$hasApproved) {
                            $pencairanStatusLabel = 'Diajukan ke Keuangan';
                            $pencairanStatusColor = 'info';
                        } else {
                            $pencairanStatusLabel = 'Pencairan Campuran';
                            $pencairanStatusColor = 'warning';
                        }
                    }

                    if ($sub) {
                        $subCarbon = Carbon::parse($sub);
                        $daysAfterEnd = $endEv->startOfDay()->diffInDays($subCarbon->startOfDay());

                        if ($subCarbon->lte($deadline)) {
                            $type = 'on_time';
                            $statusLabel = 'Submit Tepat Waktu (≤ 30 hr)';
                            $statusColor = 'success';
                            $auditReason = "LPJ diserahkan {$daysAfterEnd} hari pasca event (masih dalam batas toleransi 30 hari kalender)." . ($hasPencairan ? " Total pencairan dana: {$pencairanNominal} ({$pencairanStatusLabel})." : " (Kegiatan non-pencairan yayasan).");
                            $cntOnTime++;
                        } else {
                            $type = 'late_submitted';
                            $daysLate = $deadline->startOfDay()->diffInDays($subCarbon->startOfDay());
                            $statusLabel = 'Submit Terlambat (> 30 hr)';
                            $statusColor = 'warning';
                            $auditReason = "LPJ diserahkan {$daysAfterEnd} hari pasca event (terlambat {$daysLate} hari melewati batas H+30)." . ($hasPencairan ? " Total pencairan dana: {$pencairanNominal} ({$pencairanStatusLabel})." : " (Kegiatan non-pencairan yayasan).");
                            $cntLate++;
                        }
                        $subText = $subCarbon->format('d M Y');
                    } else {
                        if ($now->gt($deadline)) {
                            $type = 'overdue_unsubmitted';
                            $overdueDays = $deadline->startOfDay()->diffInDays($now->startOfDay());
                            $daysSinceEnd = $endEv->startOfDay()->diffInDays($now->startOfDay());
                            $statusLabel = 'Belum Setor (Overdue) ⚠️';
                            $statusColor = 'danger';
                            $auditReason = "Event telah selesai {$daysSinceEnd} hari lalu dan telah mengajukan pencairan dana sebesar {$pencairanNominal} ({$pencairanStatusLabel}), namun panitia BELUM MENYERAHKAN LPJ (melewati batas tenggat H+30 sebanyak {$overdueDays} hari). Perlu penagihan pertanggungjawaban dana yayasan.";
                            $cntOverdue++;
                        } else {
                            $type = 'ongoing_within_30';
                            $daysLeft = $now->startOfDay()->diffInDays($deadline->startOfDay());
                            $statusLabel = 'Masa Toleransi (≤ 30 hr)';
                            $statusColor = 'info';
                            $auditReason = "Event baru selesai dengan pencairan dana {$pencairanNominal} ({$pencairanStatusLabel}), masih memiliki sisa waktu {$daysLeft} hari untuk menyusun dan menyetor LPJ.";
                            $cntWithin++;
                        }
                        $subText = 'Belum Diserahkan';
                    }

                    $firstFrek = $freks->first();
                    $lpjUrl = $firstFrek ? self::safeUrl(fn() => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $firstFrek->id])) : null;
                    $pencairanUrl = self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $ev->id]));
                    $eventUrl = self::safeUrl(fn() => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $ev->id]));
                    $prokerUrl = $ev->id_program_kerja ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $ev->id_program_kerja])) : null;
                    $unitUrl = $ev->programKerja?->organization?->nama_organization ? self::safeUrl(fn() => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index', ['tableSearch' => $ev->programKerja->organization->nama_organization])) : null;

                    $items[] = [
                        'type' => $type,
                        'is_lpj_submitted' => (bool) $isLpjSubmitted,
                        'nama_kegiatan' => $ev->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                        'nama_proker' => $ev->programKerja?->nama_program_kerja ?? '-',
                        'unit' => $ev->programKerja?->organization?->nama_organization ?? 'N/A',
                        'tgl_selesai' => $endEv->format('d M Y'),
                        'tgl_deadline' => $deadline->format('d M Y'),
                        'tgl_submit' => $subText,
                        'pencairan_nominal' => $pencairanNominal,
                        'pencairan_raw' => $totalNominal,
                        'pencairan_status_label' => $pencairanStatusLabel,
                        'pencairan_status_color' => $pencairanStatusColor,
                        'pencairan_count' => $pencairanCount,
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => $auditReason,
                        'url' => $isLpjSubmitted ? ($lpjUrl ?? $pencairanUrl ?? $eventUrl) : ($pencairanUrl ?? $eventUrl ?? $prokerUrl),
                        'lpj_url' => $lpjUrl,
                        'pencairan_url' => $pencairanUrl,
                        'event_url' => $eventUrl,
                        'proker_url' => $prokerUrl,
                        'unit_url' => $unitUrl,
                        'action_label' => $isLpjSubmitted ? 'Lihat LPJ' : 'Lihat Pencairan',
                    ];
                }

                $result['filter_tabs'] = [
                    'all' => 'Semua Event Wajib LPJ (' . count($items) . ')',
                    'overdue_unsubmitted' => "⚠️ Belum Setor / Overdue ({$cntOverdue})",
                    'on_time' => "✓ Submit On-Time ({$cntOnTime})",
                    'late_submitted' => "Submit Terlambat ({$cntLate})",
                    'ongoing_within_30' => "Masa Toleransi ({$cntWithin})",
                ];

                $result['stats'] = [
                    'Total Event Wajib LPJ' => count($items),
                    'LPJ Tepat Waktu' => $cntOnTime,
                    'LPJ Terlambat' => $cntLate,
                    'Belum Setor (Overdue)' => $cntOverdue,
                    'Masa Toleransi' => $cntWithin,
                ];
                $result['items'] = $items;
                break;
        }

        // Client-side Alpine.js handles activeTab filtering seamlessly with full items available
        return $result;
    }

    /**
     * Menghitung matriks komparasi per unit untuk Kuartal tertentu dengan pengawalan ACL QueryUtils.
     */
    public static function getRekapPerUnit(string $quartal = 'Q1', ?int $tpId = null, array|int|null $allowedOrgIds = null, ?User $user = null, bool $budgetedOnly = false): array
    {
        $user = $user ?? Auth::user();
        $userAllowed = self::resolveAllowedOrgIds($user);

        $targetOrgIds = is_array($allowedOrgIds)
            ? array_values(array_filter(array_map('intval', $allowedOrgIds)))
            : ($allowedOrgIds && $allowedOrgIds > 0 ? [(int) $allowedOrgIds] : null);

        if ($userAllowed !== null) {
            if ($targetOrgIds !== null && !empty($targetOrgIds)) {
                $resolvedAllowed = array_values(array_intersect($targetOrgIds, $userAllowed));
            } else {
                $resolvedAllowed = $userAllowed;
            }
        } else {
            $resolvedAllowed = $targetOrgIds;
        }

        $period = self::getQuartalPeriod($quartal, $tpId);
        $start = $period['start'];
        $end = $period['end'];
        $now = now();

        $orgsQuery = Organization::yangDitampilkan()->orderBy('id');
        if ($resolvedAllowed !== null) {
            if (!empty($resolvedAllowed)) {
                $orgsQuery->whereIn('id', $resolvedAllowed);
            } else {
                $orgsQuery->whereRaw('1 = 0');
            }
        }
        $orgs = $orgsQuery->get();
        $rekap = [];

        foreach ($orgs as $org) {
            $orgId = $org->id;
            $orgName = $org->nama_organization;

            $eventsQuery = TanggalPelaksanaanKegiatan::query()
                ->whereBetween('tanggal_mulai_kegiatan', [$start, $end])
                ->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId))
                ->with([
                    'approvalProposal',
                    'tanggalFrekuensiPelaksanaanProject.pengajuanPencairanAnggaran',
                    'pengajuanPencairanAnggaran',
                ]);

            if ($user) {
                QueryUtils::applyAccessControl($eventsQuery, 'programKerja');
            }

            $events = $eventsQuery->get();
            if ($budgetedOnly) {
                $events = $events->filter(fn ($event) => BudgetPhaseCalculator::getDesignBudget($event, excludeBos: false) > 0
                    || BudgetPhaseCalculator::getPlanningBudget($event, excludeBos: false) > 0);
            }

            $eventIds = $events->pluck('id')->toArray();
            $totalEvents = $events->count();

            if ($totalEvents === 0) continue;

            $propMore2W = 0; $propLess2W = 0; $propAfter = 0; $totalProp = 0;
            $propUnsubmittedBudget = 0; $propNoProposalFree = 0;
            foreach ($events as $ev) {
                $p = $ev->approvalProposal;
                $design = BudgetPhaseCalculator::getDesignBudget($ev, excludeBos: false);
                $plan = BudgetPhaseCalculator::getPlanningBudget($ev, excludeBos: false);
                $isBudgeted = ($design > 0 || $plan > 0);

                if ($p) {
                    $totalProp++;
                    $sub = $p->stamp_diajukan_ke_kepala_unit ? Carbon::parse($p->stamp_diajukan_ke_kepala_unit) : Carbon::parse($p->created_at);
                    $evStart = Carbon::parse($ev->tanggal_mulai_kegiatan)->startOfDay();
                    $diff = Carbon::parse($sub)->startOfDay()->diffInDays($evStart, false);
                    if ($diff > 14) $propMore2W++;
                    elseif ($diff >= 0) $propLess2W++;
                    else $propAfter++;
                } else {
                    if ($isBudgeted) {
                        $propUnsubmittedBudget++;
                    } else {
                        $propNoProposalFree++;
                    }
                }
            }

            $budgetEventsCount = 0; $budgetTambah = 0; $budgetKurang = 0; $budgetTetap = 0; $budgetZero = 0;
            foreach ($events as $ev) {
                $design = BudgetPhaseCalculator::getDesignBudget($ev, excludeBos: false);
                $plan = BudgetPhaseCalculator::getPlanningBudget($ev, excludeBos: false);
                if ($design == 0 && $plan == 0) {
                    $budgetZero++;
                    continue;
                }
                $budgetEventsCount++;
                $diff = $plan - $design;
                if (abs($diff) < 0.01) $budgetTetap++;
                elseif ($diff > 0) $budgetTambah++;
                else $budgetKurang++;
            }

            // 3. CAPAIAN BERBASIS OUTPUT (Khusus event submit pelaksanaan)
            $unitFreqs = TanggalFrekuensiPelaksanaanProject::whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
                ->with(['rincianPeserta', 'sasaranPeserta', 'outputKunciFrekuensiKegiatan'])
                ->get();

            $unitSubmittedFreqs = $unitFreqs->filter(fn($f) => !empty($f->pelaksanaan_submitted_at) || !empty($f->lpj_submitted_at));
            $unitSubmittedEventIds = $unitSubmittedFreqs->pluck('id_tanggal_pelaksanaan_kegiatan')->unique()->values()->toArray();

            $unitTargetPeserta = 0;
            $unitHadirPeserta = 0;
            foreach ($unitSubmittedFreqs as $f) {
                $pesertas = $f->rincianPeserta;
                if ($pesertas && $pesertas->isNotEmpty()) {
                    $unitTargetPeserta += $pesertas->count();
                    $unitHadirPeserta += $pesertas->where('kehadiran', 1)->count();
                } else {
                    $sasarans = $f->sasaranPeserta;
                    if ($sasarans && $sasarans->isNotEmpty()) {
                        $unitTargetPeserta += (int) $sasarans->sum('jumlah_peserta');
                        $unitHadirPeserta += (int) $sasarans->sum(fn($s) => $s->realisasi_peserta ?? 0);
                    }
                }
            }
            $unitKehadiranPct = $unitTargetPeserta > 0 ? round(($unitHadirPeserta / $unitTargetPeserta) * 100) : 0;

            $unitPelaksanaanOutputs = OutputKunciFrekuensiKegiatan::whereIn('id_tgl_frekuensi', $unitSubmittedFreqs->pluck('id'))->get();
            $unitUnattachedOutputs = $unitPelaksanaanOutputs->filter(fn($o) => empty($o->attachment))->count();

            $unitDeletedOutputs = 0;
            if (!empty($unitSubmittedEventIds)) {
                $deletedLogsUnit = DB::table('activity_log')
                    ->where('subject_type', KegiatanOutputKunci::class)
                    ->where('event', 'deleted')
                    ->get();

                foreach ($deletedLogsUnit as $dl) {
                    $props = json_decode($dl->properties, true);
                    $old = $props['old'] ?? $props['attributes'] ?? [];
                    $evLogId = $old['Tgl Event'] ?? $old['id_tgl_event'] ?? null;
                    if ($evLogId && in_array((int) $evLogId, $unitSubmittedEventIds)) {
                        $unitDeletedOutputs++;
                    }
                }
            }

            $tasks = LinimasaProgramKerja::whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)->get();
            $tasksDone = 0; $tasksDoneOnTime = 0; $tasksDoneLate = 0; $tasksOverdue = 0;
            foreach ($tasks as $t) {
                $target = $t->rencana_selesai ? Carbon::parse($t->rencana_selesai)->endOfDay() : null;
                $actual = $t->aktual_selesai ? Carbon::parse($t->aktual_selesai) : null;
                if ($t->status == 1) {
                    $tasksDone++;
                    if ($target && $actual && $actual->startOfDay()->lte($target->startOfDay())) $tasksDoneOnTime++;
                    else $tasksDoneLate++;
                } else {
                    if ($target && $now->gt($target)) $tasksOverdue++;
                }
            }

            $totalLpjUnits = 0; $lpjSubmittedOnTime = 0; $lpjSubmittedLate = 0; $lpjOverdueUnsubmitted = 0;
            foreach ($events as $ev) {
                $freks = $ev->tanggalFrekuensiPelaksanaanProject;
                $lastEndDate = $freks->max('tanggal_selesai') ?? $ev->tanggal_selesai_kegiatan;
                if (!$lastEndDate || $lastEndDate > $end) continue;

                $endEv = Carbon::parse($lastEndDate)->endOfDay();
                if ($now->lte($endEv)) continue; // Belum selesai

                $sub = $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at');
                if (!$sub && method_exists($ev, 'approvalLpj')) {
                    $sub = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
                }
                $isLpjSubmitted = !empty($sub);

                $validPencairan = self::getValidPencairanForEvent($ev);
                $hasPencairan = $validPencairan->isNotEmpty();

                // Sesuai prinsip bisnis: Hanya event yang mengajukan pencairan anggaran
                // yang wajib ditagih LPJ-nya, atau event yang telah secara nyata menyerahkan LPJ.
                if (!$hasPencairan && !$isLpjSubmitted) {
                    continue;
                }

                $totalLpjUnits++;
                $deadline = $endEv->copy()->addDays(30)->endOfDay();

                if ($sub) {
                    if (Carbon::parse($sub)->lte($deadline)) $lpjSubmittedOnTime++;
                    else $lpjSubmittedLate++;
                } else {
                    if ($now->gt($deadline)) $lpjOverdueUnsubmitted++;
                }
            }

            $rekap[$orgId] = [
                'id' => $orgId,
                'nama' => $orgName,
                'total_event' => $totalEvents,
                'prop_total' => $totalProp,
                'prop_more_2w' => $propMore2W,
                'prop_less_2w' => $propLess2W,
                'prop_after' => $propAfter,
                'prop_unsubmitted_budget' => $propUnsubmittedBudget,
                'prop_no_proposal_free' => $propNoProposalFree,
                'budget_events' => $budgetEventsCount,
                'budget_tetap' => $budgetTetap,
                'budget_tambah' => $budgetTambah,
                'budget_kurang' => $budgetKurang,
                'budget_zero' => $budgetZero,
                'output_kehadiran_pct' => $unitKehadiranPct,
                'output_target_peserta' => $unitTargetPeserta,
                'output_hadir_peserta' => $unitHadirPeserta,
                'output_unattached' => $unitUnattachedOutputs,
                'output_total_lpj' => $unitPelaksanaanOutputs->count(),
                'output_submitted_events' => count($unitSubmittedEventIds),
                'output_deleted' => $unitDeletedOutputs,
                // Fallback compatibility keys
                'output_design' => $unitTargetPeserta,
                'output_used' => $unitHadirPeserta,
                'output_unused' => $unitUnattachedOutputs,
                'tasks_total' => $tasks->count(),
                'tasks_done' => $tasksDone,
                'tasks_on_time' => $tasksDoneOnTime,
                'tasks_late' => $tasksDoneLate,
                'tasks_overdue' => $tasksOverdue,
                'lpj_total' => $totalLpjUnits,
                'lpj_on_time' => $lpjSubmittedOnTime,
                'lpj_late_submitted' => $lpjSubmittedLate,
                'lpj_overdue' => $lpjOverdueUnsubmitted,
            ];
        }

        return $rekap;
    }

    /**
     * Generate file Excel laporan kuartal secara dinamis dan mengembalikan path file.
     */
    public static function generateExcelFile(string $quartal = 'Q1', array|int|null $orgId = null, ?int $tpId = null, ?User $user = null, bool $budgetedOnly = false): string
    {
        $user = $user ?? Auth::user();
        $allowedOrgIds = self::resolveAllowedOrgIds($user);

        $targetOrgIds = is_array($orgId)
            ? array_values(array_filter(array_map('intval', $orgId)))
            : ($orgId && $orgId > 0 ? [(int) $orgId] : []);

        if ($allowedOrgIds !== null) {
            if (!empty($targetOrgIds)) {
                $targetOrgIds = array_values(array_intersect($targetOrgIds, $allowedOrgIds));
            } else {
                $targetOrgIds = $allowedOrgIds;
            }
        }

        $tpId ??= TahunPelajaran::currentId();
        $tp = TahunPelajaran::find($tpId);
        $tpName = $tp ? $tp->tahun_pelajaran : '2026/2027';

        $period = self::getQuartalPeriod($quartal, $tpId);
        $start = $period['start'];
        $end = $period['end'];
        $now = now();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];

        $subHeaderStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];

        $titleStyle = [
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E293B']],
        ];

        $subtitleStyle = [
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '64748B']],
        ];

        $borderAll = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ];

        // SHEET 1: REKAPITULASI
        $sheetRekap = $spreadsheet->createSheet();
        $sheetRekap->setTitle('Rekapitulasi Per Unit');
        $sheetRekap->setCellValue('A1', "MATRIKS EVALUASI & KINERJA OPERASIONAL PER UNIT — {$period['label']}");
        $sheetRekap->setCellValue('A2', "Tahun Pelajaran: {$tpName} | Rentang: {$start} s/d {$end} | Dibuat: " . $now->translatedFormat('d F Y H:i'));
        $sheetRekap->getStyle('A1')->applyFromArray($titleStyle);
        $sheetRekap->getStyle('A2')->applyFromArray($subtitleStyle);

        $sheetRekap->mergeCells('A4:A5'); $sheetRekap->setCellValue('A4', 'No');
        $sheetRekap->mergeCells('B4:B5'); $sheetRekap->setCellValue('B4', 'Unit / Divisi');
        $sheetRekap->mergeCells('C4:C5'); $sheetRekap->setCellValue('C4', 'Total Event');

        $sheetRekap->mergeCells('D4:G4'); $sheetRekap->setCellValue('D4', '1. Waktu Pengajuan Proposal');
        $sheetRekap->setCellValue('D5', 'Total Prop');
        $sheetRekap->setCellValue('E5', '> 2 Minggu');
        $sheetRekap->setCellValue('F5', '≤ 2 Minggu');
        $sheetRekap->setCellValue('G5', 'Setelah Event');

        $sheetRekap->mergeCells('H4:K4'); $sheetRekap->setCellValue('H4', '2. Perubahan Anggaran (Plan vs Desain)');
        $sheetRekap->setCellValue('H5', 'Beranggaran');
        $sheetRekap->setCellValue('I5', 'Tetap');
        $sheetRekap->setCellValue('J5', 'Menambah');
        $sheetRekap->setCellValue('K5', 'Mengurangi');

        $sheetRekap->mergeCells('L4:N4'); $sheetRekap->setCellValue('L4', '3. Capaian Berbasis Output (Submit Pelaksanaan)');
        $sheetRekap->setCellValue('L5', '% Kehadiran');
        $sheetRekap->setCellValue('M5', 'Tanpa Dokumen Luaran');
        $sheetRekap->setCellValue('N5', 'Output Dihapus');

        $sheetRekap->mergeCells('O4:R4'); $sheetRekap->setCellValue('O4', '4. Disiplin Linimasa Task');
        $sheetRekap->setCellValue('O5', 'Total Task');
        $sheetRekap->setCellValue('P5', 'Selesai On-Time');
        $sheetRekap->setCellValue('Q5', 'Selesai Telat');
        $sheetRekap->setCellValue('R5', 'Overdue');

        $sheetRekap->mergeCells('S4:V4'); $sheetRekap->setCellValue('S4', '5. Kepatuhan LPJ (H+30 Pencairan)');
        $sheetRekap->setCellValue('S5', 'Event Wajib');
        $sheetRekap->setCellValue('T5', 'LPJ On-Time');
        $sheetRekap->setCellValue('U5', 'LPJ Telat');
        $sheetRekap->setCellValue('V5', 'Belum Setor (Overdue)');

        $sheetRekap->getStyle('A4:V4')->applyFromArray($headerStyle);
        $sheetRekap->getStyle('A5:V5')->applyFromArray($subHeaderStyle);

        $rekap = self::getRekapPerUnit($quartal, $tpId, !empty($targetOrgIds) ? $targetOrgIds : $allowedOrgIds, $user, $budgetedOnly);
        $row = 6;
        $no = 1;
        foreach ($rekap as $u) {
            $sheetRekap->fromArray([
                $no++,
                $u['nama'],
                $u['total_event'],
                $u['prop_total'],
                $u['prop_more_2w'] . ' (' . round(($u['prop_more_2w']/max(1,$u['prop_total']))*100) . '%)',
                $u['prop_less_2w'] . ' (' . round(($u['prop_less_2w']/max(1,$u['prop_total']))*100) . '%)',
                $u['prop_after'] . ' (' . round(($u['prop_after']/max(1,$u['prop_total']))*100) . '%)',
                $u['budget_events'],
                $u['budget_tetap'],
                $u['budget_tambah'],
                $u['budget_kurang'],
                $u['output_kehadiran_pct'] . '%',
                $u['output_unattached'],
                $u['output_deleted'],
                $u['tasks_total'],
                $u['tasks_on_time'] . ' (' . round(($u['tasks_on_time']/max(1,$u['tasks_done']))*100) . '%)',
                $u['tasks_late'] . ' (' . round(($u['tasks_late']/max(1,$u['tasks_done']))*100) . '%)',
                $u['tasks_overdue'],
                $u['lpj_total'],
                $u['lpj_on_time'],
                $u['lpj_late_submitted'],
                $u['lpj_overdue']
            ], null, "A$row");

            $sheetRekap->getStyle("A$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheetRekap->getStyle("B$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheetRekap->getStyle("C$row:V$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }
        $sheetRekap->getStyle("A4:V" . ($row - 1))->applyFromArray($borderAll);
        foreach ($sheetRekap->getColumnIterator() as $col) {
            $sheetRekap->getColumnDimension($col->getColumnIndex())->setAutoSize(true);
        }

        // Export folder
        $exportDir = storage_path('app/exports');
        if (!file_exists($exportDir)) {
            File::ensureDirectoryExists($exportDir);
        }

        $fileName = 'Laporan_Evaluasi_Kinerja_' . strtoupper($quartal) . '_' . date('Ymd_His') . '.xlsx';
        $fullPath = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        $writer = new Xlsx($spreadsheet);
        $writer->save($fullPath);

        return $fullPath;
    }
}
