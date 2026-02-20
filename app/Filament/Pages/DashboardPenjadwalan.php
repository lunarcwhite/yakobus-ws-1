<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Penjadwalan\JpMacroStatsOverview;
use App\Filament\Widgets\Penjadwalan\JpMacroStatsPerJenjangOverview;
use App\Filament\Widgets\Penjadwalan\ModalWaktuOverview;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DashboardPenjadwalan extends Page
{

    protected static ?string $navigationLabel = 'Dashboard penjadwalan';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Dashboard penjadwalan';
    protected string $view = 'filament.pages.dashboard-penjadwalan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDateRange;

    protected function getHeaderWidgets(): array
    {
        return [
            ModalWaktuOverview::class,
            JpMacroStatsOverview::class,
            JpMacroStatsPerJenjangOverview::class,
        ];
    }
}
