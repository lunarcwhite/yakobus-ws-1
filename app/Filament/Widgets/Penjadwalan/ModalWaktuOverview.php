<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Traits\HasKelasFilter;
use App\Utils\AcademicCalendar;
use App\Utils\FormatRangeTanggal;
use App\Utils\JpCalculator;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ModalWaktuOverview extends StatsOverviewWidget
{
    use HasKelasFilter;

    protected function getStats(): array
    {
        $orgId = $this->getOrgId();

        $calendar = app(AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($orgId);

        // Total hari kalender = distinct tanggal_mulai (sesuai pola kamu)
        $totalHariKalender = \App\Models\PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        // Split libur
        $nationalDates = $calendar->countNationalHolidayDays($minDate, $maxDate);
        $foundationDates = $calendar->countFoundationHolidayDays($minDate, $maxDate);

        // Hari efektif sekolah (biar konsisten dengan Tahap 1–2)
        $hariEfektifSekolah = app(JpCalculator::class)->calcHariEfektifSekolah($orgId);

        return [
            Stat::make('Total Hari Kalender', $totalHariKalender)
                ->description(FormatRangeTanggal::format($minDate, $maxDate, false)),

            Stat::make('Hari Libur Nasional', $nationalDates),

            Stat::make('Foundation Board Day', $foundationDates),

            Stat::make('Hari Efektif Sekolah', $hariEfektifSekolah)
                ->description('Total kalender - total libur'),
        ];
    }
}
