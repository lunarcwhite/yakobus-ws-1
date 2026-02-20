<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Jenjang;
use App\Utils\Penjadwalan\JpMacroStatsCalculator;
use App\Utils\FormatRangeTanggal;
use Filament\Forms\Components\Select;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JpMacroStatsOverview extends StatsOverviewWidget
{

    protected function getStats(): array
    {
        $user = auth()->user();
        $orgId = (int) ($user->id_organization ?? 5);


        $calc = app(JpMacroStatsCalculator::class);
        $res = $calc->execute($orgId);

        [$minDate, $maxDate] = $res['range'];

        $rangeLabel = $minDate && $maxDate
            ? FormatRangeTanggal::format($minDate, $maxDate, false)
            : '-';

        return [
            Stat::make('Modal JP (Slot P1)', $this->fmt($res['supply_slot']))
                ->description($rangeLabel),

            Stat::make('JP Supply P1 (Event)', $this->fmt($res['supply_event_p1']))
                ->description('Prioritas 1 yang jatuh di jam P1'),

            Stat::make('JP Overlap (P2–P4)', $this->fmt($res['overlap']))
                ->description('Bentrok terhadap jam P1'),

            Stat::make('Selisih (Modal - Demand)', $this->fmt($res['supply_slot'] - ($res['supply_event_p1'] + $res['overlap'])))
                ->description('Negatif = overload di jam P1'),
        ];
    }

    private function fmt(float|int $v): string
    {
        $v = (float) $v;
        return number_format($v, $v === floor($v) ? 0 : 2, ',', '.');
    }
}
