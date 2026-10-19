<?php

namespace App\Utils\Evaluasi;

use App\Models\ApprovalProposal;
use App\Models\KegiatanOutputKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\OutputOutcome;
use App\Models\QuartalDate;
use App\Models\TahunPelajaran;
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
    public static function getSummaryMetrics(string $quartal = 'Q1', array|int|null $orgId = null, ?int $tpId = null, ?User $user = null): array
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
            'tanggalFrekuensiPelaksanaanProject',
            'programKerja.organization',
        ])->get();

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

        // 3. OUTPUT
        $prokerIds = $events->pluck('id_program_kerja')->unique()->toArray();
        $designOutputsCount = OutputOutcome::whereHas('outcome', fn($q) => $q->whereIn('id_program_kerja', $prokerIds))->count();
        $q1Outputs = KegiatanOutputKunci::whereIn('id_tgl_event', $eventIds)->get();
        $usedDesignCount = $q1Outputs->whereNotNull('id_output_outcome')->pluck('id_output_outcome')->unique()->count();
        $unusedDesignCount = max(0, $designOutputsCount - $usedDesignCount);
        $customOutputsCount = $q1Outputs->whereNull('id_output_outcome')->count();

        // Cek deleted di activity log untuk event terkait
        $deletedOutputCount = 0;
        if (!empty($eventIds)) {
            $deletedLogs = DB::table('activity_log')
                ->where('subject_type', KegiatanOutputKunci::class)
                ->where('event', 'deleted')
                ->get();

            foreach ($deletedLogs as $dl) {
                $props = json_decode($dl->properties, true);
                $old = $props['old'] ?? $props['attributes'] ?? [];
                $evLogId = $old['Tgl Event'] ?? $old['id_tgl_event'] ?? null;
                if ($evLogId && in_array((int) $evLogId, $eventIds)) {
                    $deletedOutputCount++;
                }
            }
        }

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

        // 5. LPJ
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

            $lpjEndedEvents++;
            $deadline = $endEv->copy()->addDays(30)->endOfDay();
            $sub = $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at');
            if (!$sub && method_exists($ev, 'approvalLpj')) {
                $sub = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
            }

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
                'total_design' => $designOutputsCount,
                'used_design' => $usedDesignCount,
                'unused_design' => $unusedDesignCount,
                'custom_outputs' => $customOutputsCount,
                'deleted_count' => $deletedOutputCount,
                'pct_used' => $designOutputsCount > 0 ? round(($usedDesignCount / $designOutputsCount) * 100, 1) : 0,
                'pct_unused' => $designOutputsCount > 0 ? round(($unusedDesignCount / $designOutputsCount) * 100, 1) : 0,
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
     * Mengambil data audit drill-down transparan untuk modal scorecard.
     */
    public static function getDrillDownData(
        string $pillar,
        string $filterType = 'all',
        string $quartal = 'Q1',
        array|int|null $orgId = null,
        ?int $tpId = null,
        ?User $user = null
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
            'tanggalFrekuensiPelaksanaanProject',
            'programKerja.organization',
        ])->get();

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

                        $items[] = [
                            'type' => $type,
                            'is_submitted' => true,
                            'is_budgeted' => $isBudgeted,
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

                    if ($design == 0 && $plan == 0) {
                        $cntZero++;
                        $items[] = [
                            'type' => 'zero_budget',
                            'is_budgeted' => false,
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
                        $statusColor = 'danger';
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
                $result['title'] = 'Audit Ketepatan & Keterpakaian Output Desain';
                $result['subheading'] = 'Penelusuran output dari fase desain apakah benar teradopsi ke event di lapangan, diabaikan, atau dihapus.';
                $result['source_info'] = [
                    'tabel' => 'output_outcome (Desain), kegiatan_output_kuncis (Event), activity_log (Audit Deletion)',
                    'kolom' => 'kegiatan_output_kuncis.id_output_outcome vs output_outcome.id',
                    'rumus' => 'Terpakai: Output desain terikat di KegiatanOutputKunci event. Diabaikan: Output desain tidak terikat event manapun. Dihapus: Tercatat di log penghapusan.',
                ];
                $result['filter_tabs'] = [
                    'all' => 'Semua Output',
                    'used' => 'Terpakai di Event',
                    'unused' => 'Diabaikan (Tidak Terpakai)',
                    'deleted' => 'Dihapus Pasca-Desain ⚠️',
                ];

                $prokerIds = $events->pluck('id_program_kerja')->unique()->toArray();
                $designOutputs = OutputOutcome::whereHas('outcome', fn($q) => $q->whereIn('id_program_kerja', $prokerIds))
                    ->with('outcome.programKerja.organization')
                    ->get();

                $eventOutputs = KegiatanOutputKunci::whereIn('id_tgl_event', $eventIds)
                    ->with('tanggalPelaksanaanKegiatan')
                    ->get();

                $usedDesignMap = [];
                foreach ($eventOutputs as $eo) {
                    if ($eo->id_output_outcome) {
                        $usedDesignMap[$eo->id_output_outcome][] = $eo->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Event';
                    }
                }

                $items = [];
                $cntUsed = 0; $cntUnused = 0; $cntDeleted = 0;

                foreach ($designOutputs as $d) {
                    $isUsed = isset($usedDesignMap[$d->id]);
                    if ($isUsed) {
                        $type = 'used';
                        $statusLabel = 'Terpakai di Event';
                        $statusColor = 'success';
                        $evNames = implode(', ', array_unique($usedDesignMap[$d->id]));
                        $auditReason = "Output desain berhasil diadopsi dan dieksekusi pada event: {$evNames}.";
                        $cntUsed++;
                    } else {
                        $type = 'unused';
                        $statusLabel = 'Diabaikan (Tidak Terpakai)';
                        $statusColor = 'warning';
                        $auditReason = 'Output dirumuskan saat fase desain, namun tidak satupun event di kuartal ini yang mengaitkannya sebagai target capaian.';
                        $cntUnused++;
                    }

                    $items[] = [
                        'type' => $type,
                        'nama_output' => $d->output_outcome ?? $d->target ?? 'Output Tanpa Nama',
                        'target' => $d->target ?? '-',
                        'nama_proker' => $d->outcome?->programKerja?->nama_program_kerja ?? '-',
                        'unit' => $d->outcome?->programKerja?->organization?->nama_organization ?? 'N/A',
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => $auditReason,
                    ];
                }

                // Ambil log deleted dari activity_log
                if (!empty($eventIds)) {
                    $deletedLogs = DB::table('activity_log')
                        ->where('subject_type', KegiatanOutputKunci::class)
                        ->where('event', 'deleted')
                        ->get();

                    foreach ($deletedLogs as $dl) {
                        $props = json_decode($dl->properties, true);
                        $old = $props['old'] ?? $props['attributes'] ?? [];
                        $evLogId = $old['Tgl Event'] ?? $old['id_tgl_event'] ?? null;
                        if ($evLogId && in_array((int) $evLogId, $eventIds)) {
                            $cntDeleted++;
                            $evObj = $events->firstWhere('id', (int) $evLogId);
                            $items[] = [
                                'type' => 'deleted',
                                'nama_output' => $old['Output Kunci'] ?? $old['output_kunci'] ?? 'Output Dihapus',
                                'target' => $old['Target'] ?? $old['target'] ?? '-',
                                'nama_proker' => $evObj?->programKerja?->nama_program_kerja ?? '-',
                                'unit' => $evObj?->programKerja?->organization?->nama_organization ?? 'N/A',
                                'status_label' => 'Dihapus Pasca-Desain ⚠️',
                                'status_color' => 'danger',
                                'audit_reason' => "Terekam penghapusan output kunci dari event '{$evObj?->nama_kegiatan}' pada riwayat aktivitas tanggal " . Carbon::parse($dl->created_at)->format('d M Y H:i') . '.',
                            ];
                        }
                    }
                }

                $result['stats'] = [
                    'Total Output Desain' => count($designOutputs),
                    'Terpakai di Event' => $cntUsed,
                    'Diabaikan / Mubazir' => $cntUnused,
                    'Dihapus (Log)' => $cntDeleted,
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
                    ->with('tanggalPelaksanaanKegiatan.programKerja.organization')
                    ->get();

                $items = [];
                $cntOnTime = 0; $cntLate = 0; $cntOverdue = 0; $cntOngoing = 0;

                foreach ($tasks as $t) {
                    $ev = $t->tanggalPelaksanaanKegiatan;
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

                    $items[] = [
                        'type' => $type,
                        'task_name' => $t->kegiatan ?? 'Task Linimasa',
                        'nama_kegiatan' => $ev?->nama_kegiatan ?? '-',
                        'unit' => $ev?->programKerja?->organization?->nama_organization ?? 'N/A',
                        'target_date' => $target ? $target->format('d M Y') : '-',
                        'actual_date' => $actual ? $actual->format('d M Y') : 'Belum Selesai',
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => $auditReason,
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
                $result['subheading'] = 'Pemeriksaan kepatuhan penyerahan Laporan Pertanggungjawaban maksimal 30 hari kalender setelah event berakhir.';
                $result['source_info'] = [
                    'tabel' => 'tanggal_frekuensi_pelaksanaan_projects & tanggal_pelaksanaan_kegiatan',
                    'kolom' => 'tanggal_selesai event vs lpj_submitted_at',
                    'rumus' => 'Tenggat = Tanggal Selesai Event + 30 Hari Kalender. On-Time (submit <= tenggat), Terlambat (submit > tenggat), Overdue (belum setor & hari ini > tenggat).',
                ];
                $result['filter_tabs'] = [
                    'all' => 'Semua Event Selesai',
                    'on_time' => 'Submit On-Time (≤ 30 hr)',
                    'late_submitted' => 'Submit Terlambat (> 30 hr)',
                    'overdue_unsubmitted' => 'Belum Setor (Overdue) ⚠️',
                    'ongoing_within_30' => 'Masa Toleransi (≤ 30 hr)',
                ];

                $items = [];
                $cntOnTime = 0; $cntLate = 0; $cntOverdue = 0; $cntWithin = 0;

                foreach ($events as $ev) {
                    $freks = $ev->tanggalFrekuensiPelaksanaanProject;
                    $lastEndDate = $freks->max('tanggal_selesai') ?? $ev->tanggal_selesai_kegiatan;
                    if (!$lastEndDate || $lastEndDate > $end) continue;

                    $endEv = Carbon::parse($lastEndDate)->endOfDay();
                    if ($now->lte($endEv)) continue; // Belum selesai

                    $deadline = $endEv->copy()->addDays(30)->endOfDay();
                    $lpjSubmitted = $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at');
                    if (!$lpjSubmitted && method_exists($ev, 'approvalLpj')) {
                        $lpjSubmitted = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
                    }

                    if ($lpjSubmitted) {
                        $sub = Carbon::parse($lpjSubmitted);
                        $daysAfterEnd = $endEv->startOfDay()->diffInDays($sub->startOfDay());

                        if ($sub->lte($deadline)) {
                            $type = 'on_time';
                            $statusLabel = 'Submit Tepat Waktu (≤ 30 hr)';
                            $statusColor = 'success';
                            $auditReason = "LPJ diserahkan {$daysAfterEnd} hari pasca event (masih dalam batas toleransi 30 hari kalender).";
                            $cntOnTime++;
                        } else {
                            $type = 'late_submitted';
                            $daysLate = $deadline->startOfDay()->diffInDays($sub->startOfDay());
                            $statusLabel = 'Submit Terlambat (> 30 hr)';
                            $statusColor = 'warning';
                            $auditReason = "LPJ diserahkan {$daysAfterEnd} hari pasca event (terlambat {$daysLate} hari melewati batas H+30).";
                            $cntLate++;
                        }
                        $subText = $sub->format('d M Y');
                    } else {
                        if ($now->gt($deadline)) {
                            $type = 'overdue_unsubmitted';
                            $overdueDays = $deadline->startOfDay()->diffInDays($now->startOfDay());
                            $daysSinceEnd = $endEv->startOfDay()->diffInDays($now->startOfDay());
                            $statusLabel = 'Belum Setor (Overdue) ⚠️';
                            $statusColor = 'danger';
                            $auditReason = "Event telah selesai {$daysSinceEnd} hari lalu, namun panitia BELUM MENYERAHKAN LPJ (melewati batas tenggat H+30 sebanyak {$overdueDays} hari). Perlu teguran operasional.";
                            $cntOverdue++;
                        } else {
                            $type = 'ongoing_within_30';
                            $daysLeft = $now->startOfDay()->diffInDays($deadline->startOfDay());
                            $statusLabel = 'Masa Toleransi (≤ 30 hr)';
                            $statusColor = 'info';
                            $auditReason = "Event baru selesai, masih memiliki sisa waktu {$daysLeft} hari untuk menyusun dan menyetor LPJ.";
                            $cntWithin++;
                        }
                        $subText = 'Belum Diserahkan';
                    }

                    $items[] = [
                        'type' => $type,
                        'nama_kegiatan' => $ev->nama_kegiatan ?? 'Kegiatan Tanpa Nama',
                        'unit' => $ev->programKerja?->organization?->nama_organization ?? 'N/A',
                        'tgl_selesai' => $endEv->format('d M Y'),
                        'tgl_deadline' => $deadline->format('d M Y'),
                        'tgl_submit' => $subText,
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                        'audit_reason' => $auditReason,
                    ];
                }

                $result['stats'] = [
                    'Total Event Selesai' => count($items),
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
    public static function getRekapPerUnit(string $quartal = 'Q1', ?int $tpId = null, array|int|null $allowedOrgIds = null, ?User $user = null): array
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
                ->with(['approvalProposal', 'tanggalFrekuensiPelaksanaanProject']);

            if ($user) {
                QueryUtils::applyAccessControl($eventsQuery, 'programKerja');
            }

            $events = $eventsQuery->get();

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

            $prokerIds = $events->pluck('id_program_kerja')->unique()->toArray();
            $designOutputsCount = OutputOutcome::whereHas('outcome', fn($q) => $q->whereIn('id_program_kerja', $prokerIds))->count();
            $qOutputs = KegiatanOutputKunci::whereIn('id_tgl_event', $eventIds)->get();
            $usedDesignCount = $qOutputs->whereNotNull('id_output_outcome')->pluck('id_output_outcome')->unique()->count();
            $unusedDesignCount = max(0, $designOutputsCount - $usedDesignCount);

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

                $totalLpjUnits++;
                $deadline = $endEv->copy()->addDays(30)->endOfDay();
                $sub = $freks->whereNotNull('lpj_submitted_at')->min('lpj_submitted_at');
                if (!$sub && method_exists($ev, 'approvalLpj')) {
                    $sub = $ev->approvalLpj?->stamp_diajukan_ke_kepala_unit;
                }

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
                'output_design' => $designOutputsCount,
                'output_used' => $usedDesignCount,
                'output_unused' => $unusedDesignCount,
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
    public static function generateExcelFile(string $quartal = 'Q1', array|int|null $orgId = null, ?int $tpId = null, ?User $user = null): string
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

        $sheetRekap->mergeCells('L4:N4'); $sheetRekap->setCellValue('L4', '3. Output Kunci Desain');
        $sheetRekap->setCellValue('L5', 'Target Desain');
        $sheetRekap->setCellValue('M5', 'Dipakai');
        $sheetRekap->setCellValue('N5', 'Diabaikan');

        $sheetRekap->mergeCells('O4:R4'); $sheetRekap->setCellValue('O4', '4. Disiplin Linimasa Task');
        $sheetRekap->setCellValue('O5', 'Total Task');
        $sheetRekap->setCellValue('P5', 'Selesai On-Time');
        $sheetRekap->setCellValue('Q5', 'Selesai Telat');
        $sheetRekap->setCellValue('R5', 'Overdue');

        $sheetRekap->mergeCells('S4:V4'); $sheetRekap->setCellValue('S4', '5. Kepatuhan LPJ (H+30 Event)');
        $sheetRekap->setCellValue('S5', 'Event Selesai');
        $sheetRekap->setCellValue('T5', 'LPJ On-Time');
        $sheetRekap->setCellValue('U5', 'LPJ Telat');
        $sheetRekap->setCellValue('V5', 'Belum Setor (Overdue)');

        $sheetRekap->getStyle('A4:V4')->applyFromArray($headerStyle);
        $sheetRekap->getStyle('A5:V5')->applyFromArray($subHeaderStyle);

        $rekap = self::getRekapPerUnit($quartal, $tpId, !empty($targetOrgIds) ? $targetOrgIds : $allowedOrgIds, $user);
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
                $u['output_design'],
                $u['output_used'] . ' (' . round(($u['output_used']/max(1,$u['output_design']))*100) . '%)',
                $u['output_unused'] . ' (' . round(($u['output_unused']/max(1,$u['output_design']))*100) . '%)',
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
        $exportDir = public_path('exports');
        if (!file_exists($exportDir)) {
            mkdir($exportDir, 0755, true);
        }

        $fileName = 'Laporan_Evaluasi_Kinerja_' . strtoupper($quartal) . '_' . date('Ymd_His') . '.xlsx';
        $fullPath = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        $writer = new Xlsx($spreadsheet);
        $writer->save($fullPath);

        return $fullPath;
    }
}
