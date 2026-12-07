<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Utils\Formater\FilamentNumberFormatter;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JpPembelajaranWidget extends BaseWidget
{
    use HasPageShield;

    protected function getStats(): array
    {
        $orgId = auth()->user()->organizationId();
        $kelasList = Kelas::where('id_organization', $orgId)->get();

        $stats = [];

        foreach ($kelasList as $kelas) {
            $jp = app(JpCalculator::class)->hitungJpPembelajaranPerKelas($kelas->id);

            $stats[] = Stat::make($kelas->nama_kelas, FilamentNumberFormatter::formatDecimal($jp['totalJp'], decimalSeparator: ',', thousandsSeparator: '.') . ' JP Efektif Belajar')
                ->description('Hari efektif: ' . $jp['hariEfektif'] . ' hari')
                ->color('success');
        }

        return $stats;
    }
}
