<?php

namespace App\Utils\Penjadwalan;

use App\Models\Kelas;
use Carbon\CarbonPeriod;

class MingguStatus
{
    public function generateStatusPerMinggu(int $idOrganization, string $startDate, string $endDate): array
    {
        $jp = app(JpCalculator::class);

        $kelasList = Kelas::where('id_organization', $idOrganization)->get();

        $period = CarbonPeriod::create($startDate, '1 week', $endDate);

        $result = [];
        $weekNumber = 1;

        foreach ($period as $weekStart) {

            $weekStart = $weekStart->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();

            $totalSupply = 0;
            $totalDemand = 0;

            foreach ($kelasList as $kelas) {
                $totalSupply += $jp->hitungJpSupplyPerKelasPerMinggu($kelas->id, $weekStart, $weekEnd);
                $totalDemand += $jp->hitungJpDemandPerKelasPerMinggu($kelas->id, $weekStart, $weekEnd);
            }

            $warna = $totalDemand > $totalSupply ? 'orange' : 'hijau';

            $result[] = [
                'tanggal_mulai' => $weekStart->format('Y-m-d'),
                'tanggal_selesai' => $weekEnd->format('Y-m-d'),
                'keterangan_minggu' => "Minggu {$weekNumber}",
                'warna' => $warna,
            ];

            $weekNumber++;
        }

        return $result;
    }
}
