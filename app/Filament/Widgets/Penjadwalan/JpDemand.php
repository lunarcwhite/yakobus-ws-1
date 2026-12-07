<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Utils\Formater\FilamentNumberFormatter;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JpDemand extends BaseWidget
{
    use HasPageShield;

    protected function getStats(): array
    {
        $orgId = auth()->user()->organizationId();
        $kelasList = Kelas::where('id_organization', $orgId)->get();

        $stats = [];

        foreach ($kelasList as $kelas) {
            $jpDemand = app(JpCalculator::class)->hitungJpDemandPerKelas($kelas->id);

            $stats[] = Stat::make('JP Demand ' . $kelas->nama_kelas, FilamentNumberFormatter::formatDecimal($jpDemand, decimalSeparator: ',', thousandsSeparator: '.') . ' JP')
                ->description('Total JP Demand (P1 + beririsan P2-4)')
                ->color('danger');
        }

        return $stats;
    }
}
