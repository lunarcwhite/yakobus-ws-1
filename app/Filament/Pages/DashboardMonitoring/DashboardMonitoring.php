<?php

namespace App\Filament\Pages\DashboardMonitoring;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DashboardMonitoring extends Page
{
    use HasPageShield;
    protected static ?string $navigationLabel = 'Dashboard Monitoring';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Dashboard Monitoring';

    protected string $view = 'filament.pages.dashboard-monitoring.dashboard-monitoring';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartLine;

    protected function getHeaderWidgets(): array
    {
        return [
            Widgets\DashboardMonitoringStatsOverview::class,
            Widgets\ProgresEventChartWidget::class,
            Widgets\SebaranFaseEventChartWidget::class,
        ];
    }
}
