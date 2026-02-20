<?php

namespace App\Utils\Penjadwalan;

use App\Models\PenjadwalanEfektif;

class JpCalculator
{
    public function calcHariEfektifSekolah(int $orgId): int
    {
        $hariEfektif = PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        $calendar = app(AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($orgId);

        $holidayDays = $calendar->countHolidayDays($minDate, $maxDate);

        return max(0, $hariEfektif - $holidayDays);
    }
}
