<?php

namespace App\Utils\Budget;

use App\Models\Organization;
use App\Models\AnggaranProgramKerja;

class UnitBudgetCalculationHelper
{
    /**
     * Get the total design budget for a unit/division based on program kerjas approved by PLH.
     */
    public static function getDesignTotalBudget(int $organizationId): float
    {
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

        return $total;
    }

    /**
     * Get the real total budget for a unit/division.
     */
    public static function getRealTotalBudget(int $organizationId): float
    {
        return (float) AnggaranProgramKerja::query()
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
        $org = Organization::find($organizationId);
        if (!$org) {
            return [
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

        return [
            'exceeds' => $exceeds,
            'total' => $total,
            'baseline' => $baseline,
            'limit' => $limit,
            'percentage' => $percentage,
        ];
    }
}
