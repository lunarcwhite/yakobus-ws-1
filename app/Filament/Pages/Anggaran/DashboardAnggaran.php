<?php

namespace App\Filament\Pages\Anggaran;

use App\Filament\Widgets\Anggaran\BudgetPhaseChartWidget;
use App\Filament\Widgets\Anggaran\AnggaranPerBulanChart;
use App\Filament\Widgets\Anggaran\AnggaranPerKategoriChart;
use App\Filament\Widgets\Anggaran\MonitoringBudget;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;

class DashboardAnggaran extends Page
{
    // use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChartPie;

    protected static ?string $navigationLabel = 'Dashboard Budget';

    protected static ?string $title = 'Dashboard Budget';

    protected string $view = 'filament.pages.anggaran.dashboard-anggaran';

    protected function getHeaderWidgets(): array
    {
        return [
            BudgetPhaseChartWidget::class,
            AnggaranPerBulanChart::class,
            AnggaranPerKategoriChart::class,
            MonitoringBudget::class
        ];
    }
}
