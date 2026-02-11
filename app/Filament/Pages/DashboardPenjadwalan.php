<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Penjadwalan\DistribusiPrioritasChart;
use App\Filament\Widgets\Penjadwalan\DurasiKategoriBarChart;
use App\Filament\Widgets\Penjadwalan\JP;
use App\Filament\Widgets\Penjadwalan\KegiatanPerKategoriPieChart;
use App\Filament\Widgets\Penjadwalan\ModalVsDemandChart;
use App\Filament\Widgets\Penjadwalan\ModalWaktuOverview;
use App\Filament\Widgets\Penjadwalan\SummaryPenjadwalanCards;
use App\Filament\Widgets\Penjadwalan\TrenBulananDemandChart;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DashboardPenjadwalan extends Page
{
    protected string $view = 'filament.pages.dashboard-penjadwalan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDateRange;

    protected function getHeaderWidgets(): array
    {
        return [
            ModalWaktuOverview::class,
            SummaryPenjadwalanCards::class,
            JP::class,
            ModalVsDemandChart::class,
            DistribusiPrioritasChart::class,
            TrenBulananDemandChart::class,
            KegiatanPerKategoriPieChart::class,
            DurasiKategoriBarChart::class,
        ];
    }
}
