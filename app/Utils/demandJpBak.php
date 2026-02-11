<?php

namespace App\Utils;

use App\Models\PenjadwalanAktivitas;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class DemandJpFromActivitiesBak
{
    /**
     * Return:
     * - total_overlap_jp (float)
     * - by_priority [2=>float,3=>float,4=>float]
     * - monthly ['YYYY-MM'=>float]
     */
    public function calculate(
        int $organizationId,
        string $jamMulaiP1,   // dari Kelas: jam_efektif_mulai_pembelajaran
        string $jamSelesaiP1, // dari Kelas: jam_efektif_selesai_pembelajaran
        int $durasiPerJpMenit
    ): array {
        $durasiPerJp = max(1, $durasiPerJpMenit);

        $rows = PenjadwalanAktivitas::query()
            ->with('kategori:id,priority')
            // kalau ProgramKerja ada id_organization:
            ->whereHas('programKerja', fn($q) => $q->where('id_organization', $organizationId))
            ->whereNotNull('tanggal_mulai')
            ->whereNotNull('tanggal_selesai')
            ->whereNotNull('jam_mulai')
            ->whereNotNull('jam_selesai')
            ->get();

        $total = 0.0;
        $byPriority = [2 => 0.0, 3 => 0.0, 4 => 0.0];
        $monthly = [];

        foreach ($rows as $act) {
            $priority = (int) optional($act->kategori)->priority;
            if (!in_array($priority, [2, 3, 4], true)) {
                continue;
            }

            $startDate = Carbon::parse($act->tanggal_mulai)->startOfDay();
            $endDate   = Carbon::parse($act->tanggal_selesai)->startOfDay();

            // iterasi per hari (potong per hari)
            foreach (CarbonPeriod::create($startDate, $endDate) as $day) {
                $dateStr = $day->toDateString();

                $overlapMenit = $this->overlapMinutes(
                    aStart: $dateStr . ' ' . $act->jam_mulai,
                    aEnd: $dateStr . ' ' . $act->jam_selesai,
                    bStart: $dateStr . ' ' . $jamMulaiP1,
                    bEnd: $dateStr . ' ' . $jamSelesaiP1,
                );

                if ($overlapMenit <= 0) {
                    continue;
                }

                $jp = $overlapMenit / $durasiPerJp;

                $total += $jp;
                $byPriority[$priority] += $jp;

                $key = $day->format('Y-m');
                $monthly[$key] = ($monthly[$key] ?? 0) + $jp;
            }
        }

        ksort($monthly);

        return [
            'total_overlap_jp' => $total,
            'by_priority' => $byPriority,
            'monthly' => $monthly,
        ];
    }

    private function overlapMinutes(string $aStart, string $aEnd, string $bStart, string $bEnd): int
    {
        $as = Carbon::parse($aStart);
        $ae = Carbon::parse($aEnd);
        $bs = Carbon::parse($bStart);
        $be = Carbon::parse($bEnd);

        // normalisasi kalau input kebalik
        if ($ae->lte($as) || $be->lte($bs)) {
            return 0;
        }

        $start = $as->greaterThan($bs) ? $as : $bs;
        $end   = $ae->lessThan($be) ? $ae : $be;

        if ($end->lte($start)) {
            return 0;
        }

        return $start->diffInMinutes($end);
    }
}
