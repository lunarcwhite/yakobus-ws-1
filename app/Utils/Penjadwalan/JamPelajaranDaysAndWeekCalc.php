<?php

namespace App\Utils\Penjadwalan;

use Illuminate\Support\Carbon;

class JamPelajaranDaysAndWeekCalc
{
    public function calculateWeeklyJp(array $scheduleItems, float $durasiPerJp): int
    {
        $totalWeeklyJp = 0;

        foreach ($scheduleItems as $item) {
            $stats = $this->calculateDailyStats(
                $item['jam_efektif_mulai_pembelajaran'] ?? null,
                $item['jam_efektif_selesai_pembelajaran'] ?? null,
                $item['jamIstirahat'] ?? [],
                $durasiPerJp
            );

            $totalWeeklyJp += $stats['daily_jp'];
        }

        return $totalWeeklyJp;
    }

    public function calculateDailyStats(?string $start, ?string $end, iterable $breaks, float $durasiPerJp): array
    {
        $minutes = 0;

        if ($start && $end) {
            $s = Carbon::parse($start);
            $e = Carbon::parse($end);
            $minutes = $e->diffInMinutes($s, true);
        }

        foreach ($breaks as $break) {
            // Handle both array access and object access
            $bStart = data_get($break, 'jam_mulai');
            $bEnd = data_get($break, 'jam_selesai');

            if ($bStart && $bEnd) {
                $minutes -= Carbon::parse($bEnd)->diffInMinutes(Carbon::parse($bStart), true);
            }
        }

        $dailyJp = ($durasiPerJp > 0 && $minutes > 0) ? (int) floor($minutes / $durasiPerJp) : 0;

        return [
            'total_durasi' => max(0, $minutes),
            'daily_jp' => $dailyJp,
        ];
    }
}
