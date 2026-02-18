<?php

namespace App\Utils\ScheduleConflict;

use Carbon\Carbon;

class OverlapEngine
{
    /**
     * Overlap rule dengan buffer:
     * - slotA dan slotB dianggap overlap kalau rentang mereka bersinggungan setelah "melebar" bufferMinutes.
     * - bufferMinutes=0 => back-to-back TIDAK konflik (strict).
     */
    public static function overlaps(Slot $a, Slot $b, int $bufferMinutes = 0): bool
    {
        $aStart = $a->startAt->copy()->subMinutes($bufferMinutes);
        $aEnd   = $a->endAt->copy()->addMinutes($bufferMinutes);

        // Strict overlap: start < otherEnd AND end > otherStart
        return $aStart->lt($b->endAt) && $aEnd->gt($b->startAt);
    }

    public static function fmt(Carbon $dt): string
    {
        return $dt->translatedFormat('d F Y H:i');
    }
}
