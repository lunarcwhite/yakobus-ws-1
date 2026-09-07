<?php

namespace App\Utils\Budget;

use App\Models\Organization;
use App\Models\AnggaranProgramKerja;

class UnitBudgetCalculationHelper
{
    protected static array $memoizedDesignTotalBudget = [];
    protected static array $memoizedRealTotalBudget = [];
    protected static array $memoizedCheckExceedsLimit = [];

    public static function clearMemoizedCalculations(): void
    {
        self::$memoizedDesignTotalBudget = [];
        self::$memoizedRealTotalBudget = [];
        self::$memoizedCheckExceedsLimit = [];
    }

    /**
     * Get the total design budget for a unit/division based on program kerjas approved by PLH.
     */
    public static function getDesignTotalBudget(int $organizationId): float
    {
        if (isset(self::$memoizedDesignTotalBudget[$organizationId])) {
            return self::$memoizedDesignTotalBudget[$organizationId];
        }

        $events = \App\Models\TanggalPelaksanaanKegiatan::query()
            ->whereHas('programKerja', function ($q) use ($organizationId) {
                $q->whereNull('deleted_at')
                    ->doesntHave('programKerjaInvestasi')
                    ->where('id_organization', $organizationId)
                    ->where('status_approval', \App\Enums\StatusApproval::DIAPPROVE_PLH);
            })
            ->get();

        $total = 0.0;
        foreach ($events as $event) {
            $total += \App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event, true);
        }

        return self::$memoizedDesignTotalBudget[$organizationId] = $total;
    }

    /**
     * Get the real total budget for a unit/division.
     */
    public static function getRealTotalBudget(int $organizationId): float
    {
        if (isset(self::$memoizedRealTotalBudget[$organizationId])) {
            return self::$memoizedRealTotalBudget[$organizationId];
        }

        return self::$memoizedRealTotalBudget[$organizationId] = (float) AnggaranProgramKerja::query()
            ->whereNotNull('id_tanggal_pelaksanaan_kegiatan')
            ->whereDoesntHave('sumberDana', function ($q) {
                $q->where('slug', 'bos');
            })
            ->whereHas('programKerja', function ($q) use ($organizationId) {
                $q->whereNull('deleted_at')
                    ->doesntHave('programKerjaInvestasi')
                    ->where('id_organization', $organizationId);
            })
            ->sum('total_budget_line');
    }

    /**
     * Check if the real total budget exceeds the baseline + 5% stretch limit.
     */
    public static function checkExceedsLimit(int $organizationId): array
    {
        if (isset(self::$memoizedCheckExceedsLimit[$organizationId])) {
            return self::$memoizedCheckExceedsLimit[$organizationId];
        }

        $org = Organization::find($organizationId);
        if (!$org) {
            return self::$memoizedCheckExceedsLimit[$organizationId] = [
                'exceeds' => false,
                'total' => 0.0,
                'baseline' => 0.0,
                'limit' => 0.0,
                'percentage' => 0.0,
            ];
        }

        $baseline = (float) $org->anggaran_organization;
        if ($baseline <= 0) {
            $baseline = self::getDesignTotalBudget($organizationId);
        }

        $total = self::getRealTotalBudget($organizationId);
        $limit = $baseline * 1.05;
        $exceeds = ($baseline > 0) && ($total > $limit);
        $percentage = $baseline > 0 ? (($total - $baseline) / $baseline) * 100 : 0.0;

        return self::$memoizedCheckExceedsLimit[$organizationId] = [
            'exceeds' => $exceeds,
            'total' => $total,
            'baseline' => $baseline,
            'limit' => $limit,
            'percentage' => $percentage,
        ];
    }

    /**
     * Get the total cash in (pengembalian dana) for a unit/division.
     */
    public static function getTotalCashInUnit(int $organizationId): float
    {
        return (float) \App\Models\CashIn::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($organizationId) {
                $q->whereNull('deleted_at')
                    ->doesntHave('programKerjaInvestasi')
                    ->where('id_organization', $organizationId);
            })
            ->sum('jumlah_yang_dikembalikan');
    }

    /**
     * Get the total defisit (penggantian kelebihan belanja LPJ) for a unit/division.
     */
    public static function getTotalDefisitUnit(int $organizationId): float
    {
        return (float) \App\Models\Defisit::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($organizationId) {
                $q->whereNull('deleted_at')
                    ->doesntHave('programKerjaInvestasi')
                    ->where('id_organization', $organizationId);
            })
            ->sum('jumlah_defisit');
    }

    /**
     * Get total net disbursed budget for a unit (gross preparation - cash in + defisit).
     */
    public static function getNetDisbursedBudget(int $organizationId): float
    {
        $events = \App\Models\TanggalPelaksanaanKegiatan::query()
            ->whereHas('programKerja', function ($q) use ($organizationId) {
                $q->whereNull('deleted_at')
                    ->doesntHave('programKerjaInvestasi')
                    ->where('id_organization', $organizationId);
            })
            ->get();

        $grossPreparation = 0.0;
        foreach ($events as $event) {
            $grossPreparation += BudgetPhaseCalculator::getPersiapanBudgetTotal($event, true);
        }

        $cashIn = self::getTotalCashInUnit($organizationId);
        $defisit = self::getTotalDefisitUnit($organizationId);

        return max(0.0, $grossPreparation - $cashIn + $defisit);
    }

    /**
     * Get remaining available budget for a unit (baseline/planning - net disbursed).
     */
    public static function getSisaBudgetTersediaUnit(int $organizationId): float
    {
        $org = Organization::find($organizationId);
        $baseline = $org ? (float) $org->anggaran_organization : 0.0;
        if ($baseline <= 0) {
            $baseline = self::getDesignTotalBudget($organizationId);
        }

        $netDisbursed = self::getNetDisbursedBudget($organizationId);

        return max(0.0, $baseline - $netDisbursed);
    }
}
