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
                if ($persentase != 0) {
                    $simbol = $persentase > 0 ? '+' : '';
                    $teksPersen = $simbol . round($persentase, 1) . '%';
                    return [
                        'status' => true,
                        'message' => "Perubahan budget: {$teksPersen}",
                        'color' => $persentase > 0 ? 'warning' : 'success',
                        'icon' => $persentase > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle'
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
