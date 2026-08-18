<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;
use App\Utils\Penjadwalan\AcademicCalendar;
use App\Utils\Formater\FormatRangeTanggal;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ModalWaktuOverview extends StatsOverviewWidget
{
    use HasPageShield;

    protected function getStats(): array
    {
        $user = auth()->user();
        $orgId = $user->organizationId() ?? 5;

        $idKelas = Kelas::where("id_organization", $orgId)->first()->value("id");

        $calendar = app(AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($idKelas);

        // Total hari kalender = distinct tanggal_mulai (sesuai pola kamu)
        $totalHariKalender = PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        // Split libur (DISCOPE oleh tanggal efektif)
        $nationalDates = $calendar->countNationalHolidayDays($idKelas, $minDate, $maxDate);
        $foundationDates = $calendar->countFoundationHolidayDays($idKelas, $minDate, $maxDate);

        // Hari efektif sekolah (biar konsisten dengan Tahap 1–2)
        $hariEfektifSekolah = app(JpCalculator::class)->calcHariEfektifSekolah($idKelas);

        return [
            // Stat::make('Total Hari Kalender', $totalHariKalender)
            //     ->description(FormatRangeTanggal::format($minDate, $maxDate, false)),

            Stat::make('Hari Libur Nasional', $nationalDates),

            Stat::make('Foundation Board Day', $foundationDates),

            // Stat::make('Hari Efektif Sekolah', $hariEfektifSekolah)
            //     ->description('Total kalender - total libur'),
        ];
    }
}
