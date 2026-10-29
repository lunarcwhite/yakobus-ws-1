<?php

namespace App\Utils\Finance;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Builder;

class DashboardFinanceMetrics
{
    public static function getDisbursementMetrics(): array
    {
        $approvedRequests = self::approvedRequestsQuery();
        $requestCount = (clone $approvedRequests)->count();
        $requestedAmount = (float) (clone $approvedRequests)->sum('total_pencairan');

        $cashTaken = (float) PengajuanAnggaranDiambil::query()
            ->whereHas('pengajuanPencairanAnggaran', function (Builder $query) {
                self::applyApprovedCashRequest($query);
                self::applyAccessControl($query);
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

    private static function approvedRequestsQuery(): Builder
    {
        $query = PengajuanPencairanAnggaran::query()
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->where('total_pencairan', '>', 0);

        self::applyAccessControl($query);

        return $query;
    }

    private static function applyAccessControl(Builder $query): void
    {
        $query->where(function (Builder $scope) {
            $scope->whereHas('tanggalPelaksanaanKegiatan.programKerja', fn (Builder $project) => QueryUtils::applyAccessControl($project))
                ->orWhereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn (Builder $project) => QueryUtils::applyAccessControl($project));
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
