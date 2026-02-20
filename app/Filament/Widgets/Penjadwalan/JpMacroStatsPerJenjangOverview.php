<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Utils\Penjadwalan\JpMacroStatsPerJenjangCalculator;
use App\Utils\FormatRangeTanggal;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JpMacroStatsPerJenjangOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();
        $orgId = (int) ($user->id_organization ?? 0);

        $calc = app(JpMacroStatsPerJenjangCalculator::class);
        $res = $calc->execute($orgId);

        [$minDate, $maxDate] = $res['range'];

        $rangeLabel = $minDate && $maxDate
            ? FormatRangeTanggal::format($minDate, $maxDate, false)
            : '-';

        $stats = [];

        foreach ($res['items'] as $row) {
            $title = (string) $row['jenjang'];

            // angka utama: Selisih (Modal - Demand)
            $main = $this->fmt($row['diff']);

            $desc = "Modal {$this->fmt($row['modal'])} • Demand {$this->fmt($row['demand'])} (P1 {$this->fmt($row['supply_p1'])} + Ovl {$this->fmt($row['overlap'])})";

            $stats[] = Stat::make($title, $main)
                ->description($rangeLabel . ' — ' . $desc);
        }

        return $stats;
    }

    private function fmt(float|int $v): string
    {
        $v = (float) $v;
        return number_format($v, $v === floor($v) ? 0 : 2, ',', '.');
    }
}
