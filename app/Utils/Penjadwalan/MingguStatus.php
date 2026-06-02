<?php

namespace App\Utils\Penjadwalan;

use Carbon\Carbon;
use Carbon\CarbonPeriod;

class MingguStatus
{
    public function generateStatusPerMinggu(int $idKelas, string $startDate, string $endDate): array
    {
        $jp = app(JpCalculator::class);

        $period = CarbonPeriod::create($startDate, '1 week', $endDate);

        $result = [];
        $weekNumber = 1;

        foreach ($period as $weekStart) {

            $weekStart = $weekStart->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();

            $totalSupply = 0;
            $totalDemand = 0;

            $totalSupply += $jp->hitungJpSupplyPerKelasPerMinggu($idKelas, $weekStart, $weekEnd);
            $totalDemand += $jp->hitungJpDemandPerKelasPerMinggu($idKelas, $weekStart, $weekEnd);

            $adaGangguan = $jp->adaGangguanPembelajaranPerMinggu($idKelas, $weekStart, $weekEnd);

            $warna = ($totalDemand > $totalSupply || $adaGangguan)
                ? 'orange'
                : 'hijau';

            $weekdayStart = $weekStart->copy()->startOfWeek(); // Senin
            $weekdayEnd = $weekdayStart->copy()->addDays(4);   // Jumat

            $result[] = [
                'tanggal_mulai' => $weekdayStart->format('Y-m-d'),
                'tanggal_selesai' => $weekdayEnd->format('Y-m-d'),
                'keterangan_minggu' => "Minggu {$weekNumber}",
                'warna' => $warna,
            ];

            $weekNumber++;
        }

        return $result;
    }
}
