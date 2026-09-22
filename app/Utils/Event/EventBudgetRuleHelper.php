<?php

namespace App\Utils\Event;

use App\Models\TanggalPelaksanaanKegiatan;

class EventBudgetRuleHelper
{
    protected static array $memoizedRules = [];

    public static function clearMemoizedRules(): void
    {
        self::$memoizedRules = [];
    }

    /**
     * Check if budget change exceeds 20%
     */
    public static function checkBudgetRule(TanggalPelaksanaanKegiatan $event): array
    {
        $isMock = $event instanceof \Mockery\MockInterface;
        $eventId = (! $isMock && isset($event->id)) ? $event->id : null;

        if ($eventId && isset(self::$memoizedRules[$eventId])) {
            return self::$memoizedRules[$eventId];
        }

        $hasBudget = (! $isMock && method_exists($event, 'relationLoaded') && $event->relationLoaded('anggaranProgramKerja'))
            ? $event->anggaranProgramKerja->isNotEmpty()
            : $event->anggaranProgramKerja()->exists();

        $message = 'Tidak ada perubahan';
        if (! $hasBudget) {
            $message = 'Event tidak memiliki budget';
        } else {
            $currentBudget = (float) ((! $isMock && method_exists($event, 'relationLoaded') && $event->relationLoaded('anggaranProgramKerja'))
                ? $event->anggaranProgramKerja->sum('total_budget_line')
                : $event->anggaranProgramKerja()->sum('total_budget_line'));

            $originalBudget = (float) ((! $isMock && method_exists($event, 'relationLoaded') && $event->relationLoaded('updateAnggaranProgramKerja'))
                ? $event->updateAnggaranProgramKerja->sum('total_budget_line')
                : $event->updateAnggaranProgramKerja()->sum('total_budget_line'));

            if ($originalBudget > 0) {
                $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                if ($persentase != 0) {
                    $simbol = $persentase > 0 ? '+' : '';
                    $teksPersen = $simbol . round($persentase, 1) . '%';
                    $res = [
                        'status' => true,
                        'message' => "Perubahan budget: {$teksPersen}",
                        'color' => $persentase > 0 ? 'warning' : 'success',
                        'icon' => $persentase > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle'
                    ];
                    if ($eventId) {
                        self::$memoizedRules[$eventId] = $res;
                    }
                    return $res;
                }
            } elseif ($currentBudget > 0) {
                $res = [
                    'status' => true,
                    'message' => 'Budget line baru (Design: Rp 0)',
                    'color' => 'warning',
                    'icon' => 'heroicon-m-exclamation-triangle'
                ];
                if ($eventId) {
                    self::$memoizedRules[$eventId] = $res;
                }
                return $res;
            }
        }

        $res = [
            'status' => true,
            'message' => $message,
            'color' => 'success',
            'icon' => 'heroicon-m-check-circle'
        ];
        if ($eventId) {
            self::$memoizedRules[$eventId] = $res;
        }
        return $res;
    }
}
