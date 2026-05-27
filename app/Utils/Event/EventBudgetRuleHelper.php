<?php

namespace App\Utils\Event;

use App\Models\TanggalPelaksanaanKegiatan;

class EventBudgetRuleHelper
{
    /**
     * Check if budget change exceeds 20%
     */
    public static function checkBudgetRule(TanggalPelaksanaanKegiatan $event): array
    {
        $message = 'Tidak ada perubahan';
        if (!$event->anggaranProgramKerja()->exists()) {
            $message = 'Event tidak memiliki budget';
        } else {
            $currentBudget = $event->anggaranProgramKerja()->sum('total_budget_line');
            $originalBudget = $event->updateAnggaranProgramKerja()->sum('total_budget_line');

            if ($originalBudget > 0) {
                $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                if ($persentase > 20) {
                    return [
                        'status' => false,
                        'message' => 'Perubahan budget melebihi batas maksimal (20%)',
                        'color' => 'danger',
                        'icon' => 'heroicon-m-exclamation-triangle'
                    ];
                }
            }
        }

        return [
            'status' => true,
            'message' => $message,
            'color' => 'success',
            'icon' => 'heroicon-m-check-circle'
        ];
    }
}
