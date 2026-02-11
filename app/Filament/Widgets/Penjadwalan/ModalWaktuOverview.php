<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Utils\FormatRangeTanggal;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class ModalWaktuOverview extends StatsOverviewWidget
{

    protected function getStats(): array
    {
        $user = Auth::user();
        $idOrganization = $user->id_organization;
        $range = PenjadwalanEfektif::query()
            ->where('id_unit', $idOrganization)
            ->selectRaw('MIN(tanggal_mulai) as min_date, MAX(tanggal_mulai) as max_date')
            ->first();
        $hariEfektif = PenjadwalanEfektif::query()
            ->where('id_unit', $idOrganization)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');
        $nationalDates = PenjadwalanHariLibur::query()
            ->get(['start_date', 'end_date'])
            ->flatMap(function ($row) {
                $start = Carbon::parse($row->start_date)->startOfDay();
                $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                // hasilkan list tanggal (Y-m-d) untuk tiap hari dalam range
                return collect(CarbonPeriod::create($start, $end))
                    ->map(fn($d) => $d->toDateString());
            })
            ->unique()
            ->count();

        $foundationDates = PenjadwalanHariPondasi::query()
            ->get(['start_date', 'end_date'])
            ->flatMap(function ($row) {
                $start = Carbon::parse($row->start_date)->startOfDay();
                $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                // hasilkan list tanggal (Y-m-d) untuk tiap hari dalam range
                return collect(CarbonPeriod::create($start, $end))
                    ->map(fn($d) => $d->toDateString());
            })
            ->unique()
            ->count();

        $totalEfektif = $hariEfektif - ($nationalDates + $foundationDates);

        return [
            Stat::make('Total Hari Kalender', $hariEfektif)
                ->description(FormatRangeTanggal::format($range['min_date'], $range['max_date'], false)),
            Stat::make('Hari Libur Nasional', $nationalDates),
            Stat::make('Foundation Board Day', $foundationDates),
            Stat::make('Hari Efektif Sekolah', $totalEfektif)
                ->description('Total kalender - total libur'),
        ];
    }
}
