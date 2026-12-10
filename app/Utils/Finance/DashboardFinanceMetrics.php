<?php

namespace App\Utils\Finance;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Models\ApprovalProposal;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\Organization;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Budget\UnitBudgetCalculationHelper;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardFinanceMetrics
{
    public static function getDisbursementMetrics(?int $organizationId = null): array
    {
        $approvedRequests = self::approvedRequestsQuery($organizationId);
        $requestCount = (clone $approvedRequests)->count();
        $requestedAmount = (float) (clone $approvedRequests)->sum('total_pencairan');

        $cashTaken = (float) PengajuanAnggaranDiambil::query()
            ->whereHas('pengajuanPencairanAnggaran', function (Builder $query) use ($organizationId) {
                self::applyApprovedCashRequest($query);
                self::applyAccessControl($query, $organizationId);
            })
            ->sum('jumlah_anggaran_yang_diambil');

        $paidTransfers = (clone $approvedRequests)
            ->whereIn('jenis_pencairan_anggaran', LpjBudgetHelper::JENIS_TRANSFER)
            ->whereHas('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer', fn (Builder $query) => $query->whereNotNull('tanggal_pembayaran'));

        $transferPaidAmount = (float) (clone $paidTransfers)->sum('total_pencairan');
        $fullyTakenCashCount = (clone $approvedRequests)
            ->where('jenis_pencairan_anggaran', LpjBudgetHelper::JENIS_CASH)
            ->whereRaw(
                'COALESCE((SELECT SUM(paad.jumlah_anggaran_yang_diambil) FROM pengajuan_anggaran_diambil paad WHERE paad.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id), 0) >= pengajuan_pencairan_anggarans.total_pencairan'
            )
            ->count();

        $fullyPaidCount = $fullyTakenCashCount + (clone $paidTransfers)->count();
        $paidAmount = $cashTaken + $transferPaidAmount;

        return [
            'request_count' => $requestCount,
            'fully_paid_count' => $fullyPaidCount,
            'fully_paid_percentage' => $requestCount > 0 ? ($fullyPaidCount / $requestCount) * 100 : null,
            'requested_amount' => $requestedAmount,
            'paid_amount' => $paidAmount,
            'realization_percentage' => $requestedAmount > 0 ? ($paidAmount / $requestedAmount) * 100 : null,
        ];
    }

    public static function getBudgetMonitoringMetrics(?int $organizationId = null): array
    {
        $orgQuery = Organization::yangDitampilkan();
        if ($organizationId !== null) {
            $orgQuery->where('id', $organizationId);
        }
        $organizations = $orgQuery->get();

        $plafon = 0.0;
        $realBudget = 0.0;
        foreach ($organizations as $org) {
            $limitInfo = UnitBudgetCalculationHelper::checkExceedsLimit((int) $org->id);
            $plafon += (float) $limitInfo['baseline'];
            $realBudget += (float) $limitInfo['total'];
        }

        $cashInQuery = CashIn::query();
        $defisitQuery = Defisit::query();
        if ($organizationId !== null) {
            $cashInQuery->whereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn (Builder $q) => $q->where('id_organization', $organizationId));
            $defisitQuery->whereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn (Builder $q) => $q->where('id_organization', $organizationId));
        }

        $lpjBase = self::budgetedLpjFrequencyQuery($organizationId);
        $lpjEligibleCount = (clone $lpjBase)->count();
        $lpjSubmittedCount = (clone $lpjBase)->whereNotNull('lpj_submitted_at')->count();
        $lpjApprovedCount = (clone $lpjBase)
            ->whereNotNull('lpj_submitted_at')
            ->whereHas('approvalLpj', fn (Builder $q) => $q->whereIn('status_approved', [
                StatusApprovalProposal::DIAPPROVE_FINANCE->value,
                StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value,
            ]))
            ->count();

        return [
            'plafon' => $plafon,
            'real_budget' => $realBudget,
            'sisa_plafon' => $plafon - $realBudget,
            'serapan_persen' => $plafon > 0 ? ($realBudget / $plafon) * 100 : null,
            'cash_in_total' => (float) $cashInQuery->sum('jumlah_yang_dikembalikan'),
            'defisit_total' => (float) $defisitQuery->sum('jumlah_defisit'),
            'lpj_eligible_count' => $lpjEligibleCount,
            'lpj_submitted_count' => $lpjSubmittedCount,
            'lpj_approved_count' => $lpjApprovedCount,
            'lpj_compliance_pct' => $lpjEligibleCount > 0 ? ($lpjSubmittedCount / $lpjEligibleCount) * 100 : null,
        ];
    }

    public static function getQueueCounts(?int $organizationId = null): array
    {
        $proposalCount = self::budgetedProposalQuery($organizationId)
            ->whereIn('status_approved', array_map(static fn (StatusApprovalProposal $s): int => $s->value, StatusApprovalProposal::pendingFinance()))
            ->count();

        $pencairanCount = self::pendingActionPencairanQuery($organizationId)->count();

        $honorQuery = PengajuanHonor::query()
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value);
        if ($organizationId !== null) {
            $honorQuery->where('id_organization', $organizationId);
        }
        $honorCount = $honorQuery->count();

        $lpjCount = self::budgetedLpjFrequencyQuery($organizationId)
            ->whereNotNull('lpj_submitted_at')
            ->whereHas('approvalLpj', fn (Builder $q) => $q->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value))
            ->count();

        return [
            'proposal' => $proposalCount,
            'pencairan' => $pencairanCount,
            'honor' => $honorCount,
            'lpj' => $lpjCount,
        ];
    }

    public static function budgetedProposalQuery(?int $organizationId = null): Builder
    {
        $query = ApprovalProposal::query()
            ->whereHas('tanggalPelaksanaanKegiatan', function (Builder $event) {
                $event->where(function (Builder $budget) {
                    $budget->whereHas('anggaranProgramKerja', fn (Builder $lines) => $lines->where('total_budget_line', '>', 0))
                        ->orWhereHas('updateAnggaranProgramKerja', fn (Builder $lines) => $lines->where('total_budget_line', '>', 0));
                });
            });

        QueryUtils::applyAccessControl($query, 'programKerja');

        if ($organizationId !== null) {
            $query->whereHas('programKerja', fn (Builder $pk) => $pk->where('id_organization', $organizationId));
        }

        return $query;
    }

    public static function pencairanBaseQuery(?int $organizationId = null): Builder
    {
        $query = PengajuanPencairanAnggaran::query()
            ->where('total_pencairan', '>', 0);

        self::applyAccessControl($query, $organizationId);

        return $query;
    }

    public static function pendingActionPencairanQuery(?int $organizationId = null): Builder
    {
        return self::pencairanBaseQuery($organizationId)
            ->where(function (Builder $q) {
                $q->whereIn('status_approval', [
                    StatusApprovalPencairanAnggaran::PENDING->value,
                    StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
                ])->orWhere(function (Builder $approved) {
                    $approved->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value)
                        ->where(function (Builder $unsettled) {
                            $unsettled->where(function (Builder $cash) {
                                $cash->where('jenis_pencairan_anggaran', LpjBudgetHelper::JENIS_CASH)
                                    ->whereRaw(
                                        'COALESCE((SELECT SUM(paad.jumlah_anggaran_yang_diambil) FROM pengajuan_anggaran_diambil paad WHERE paad.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id), 0) < pengajuan_pencairan_anggarans.total_pencairan'
                                    );
                            })->orWhere(function (Builder $transfer) {
                                $transfer->whereIn('jenis_pencairan_anggaran', LpjBudgetHelper::JENIS_TRANSFER)
                                    ->whereDoesntHave('ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer', fn (Builder $t) => $t->whereNotNull('tanggal_pembayaran'));
                            });
                        });
                });
            });
    }

    public static function budgetedLpjFrequencyQuery(?int $organizationId = null): Builder
    {
        $query = TanggalFrekuensiPelaksanaanProject::query()
            ->whereHas('tanggalPelaksanaanKegiatan', function (Builder $event) {
                $event->where(function (Builder $budget) {
                    $budget->whereHas('anggaranProgramKerja', fn (Builder $lines) => $lines->where('total_budget_line', '>', 0))
                        ->orWhereHas('updateAnggaranProgramKerja', fn (Builder $lines) => $lines->where('total_budget_line', '>', 0));
                })->where(function (Builder $frequency) {
                    $frequency->whereIn('frekuensi', StatusFrekuensi::multiTanggalValues())
                        ->orWhere(function (Builder $single) {
                            $single->whereIn('frekuensi', StatusFrekuensi::singleTanggalValues())
                                ->where('tanggal_frekuensi_pelaksanaan_projects.id', '=', DB::table('tanggal_frekuensi_pelaksanaan_projects as representative')
                                    ->select('representative.id')
                                    ->whereColumn('representative.id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
                                    ->orderByRaw('CASE WHEN representative.lpj_submitted_at IS NULL THEN 1 ELSE 0 END')
                                    ->orderBy('representative.tanggal_mulai')
                                    ->orderBy('representative.id')
                                    ->limit(1));
                        });
                });
            });

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        if ($organizationId !== null) {
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', fn (Builder $pk) => $pk->where('id_organization', $organizationId));
        }

        return $query;
    }

    private static function approvedRequestsQuery(?int $organizationId = null): Builder
    {
        $query = PengajuanPencairanAnggaran::query()
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->where('total_pencairan', '>', 0);

        self::applyAccessControl($query, $organizationId);

        return $query;
    }

    private static function applyAccessControl(Builder $query, ?int $organizationId = null): void
    {
        $query->where(function (Builder $scope) use ($organizationId) {
            $scope->whereHas('tanggalPelaksanaanKegiatan.programKerja', function (Builder $project) use ($organizationId) {
                QueryUtils::applyAccessControl($project);
                if ($organizationId !== null) {
                    $project->where('id_organization', $organizationId);
                }
            })->orWhereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', function (Builder $project) use ($organizationId) {
                QueryUtils::applyAccessControl($project);
                if ($organizationId !== null) {
                    $project->where('id_organization', $organizationId);
                }
            });
        });
    }

    private static function applyApprovedCashRequest(Builder $query): Builder
    {
        return $query
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->where('jenis_pencairan_anggaran', LpjBudgetHelper::JENIS_CASH)
            ->where('total_pencairan', '>', 0);
    }
}
