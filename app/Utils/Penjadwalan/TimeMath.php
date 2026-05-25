<?php

namespace App\Utils\Penjadwalan;

use Carbon\Carbon;

class TimeMath
{
    public static function minutesDiff(?string $mulai, ?string $selesai): int
    {
        if (! $mulai || ! $selesai) return 0;

        $m = Carbon::parse($mulai);
        $s = Carbon::parse($selesai);

        $diff = $m->diffInMinutes($s, false);
        return $diff > 0 ? $diff : 0;
    }

    /**
     * parse "HH:MM" / "HH:MM:SS" ke menit dari 00:00
     */
    public static function parseTimeToMinutes(string $time): int
    {
        $parts = explode(':', $time);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        return ($h * 60) + $m;
    }

    /**
     * overlap menit dari dua interval [aStart,aEnd] & [bStart,bEnd]
     */
    public static function overlapMinutes(int $aStart, int $aEnd, int $bStart, int $bEnd): int
    {
        $start = max($aStart, $bStart);
        $end   = min($aEnd, $bEnd);
        return max(0, $end - $start);
    }
}
