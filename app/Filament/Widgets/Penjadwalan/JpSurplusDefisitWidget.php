<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Utils\Formater\FilamentNumberFormatter;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JpSurplusDefisitWidget extends StatsOverviewWidget
{
    use HasPageShield;

    protected function getStats(): array
    {
        $orgId = auth()->user()->organizationId();

        $calc = app(JpCalculator::class);

        $kelasList = Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->get(['id', 'nama_kelas']);

        $stats = [];

        foreach ($kelasList as $kelas) {
            $supply = (float) $calc->hitungJpSupplyPerKelas($kelas->id);
            $demand = (float) $calc->hitungJpDemandPerKelas($kelas->id);

            $selisih = $supply - $demand;

            $stats[] = Stat::make($kelas->nama_kelas, FilamentNumberFormatter::formatDecimal($selisih, decimalSeparator: ',', thousandsSeparator: '.') . ' JP')
                ->description($selisih >= 0 ? 'Surplus' : 'Defisit')
                ->color($selisih >= 0 ? 'success' : 'danger');
        }

        return $stats;
    }
}
