<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ProgramKerja\ProgramKerjaStatsOverview;
use App\Filament\Widgets\TujuanStrategis\TujuanStrategisOverviewWidget;
use App\Filament\Widgets\TujuanStrategis\TujuanStrategisDetailWidget;
use App\Imports\DatabaseImport;
use App\Filament\Widgets\ProgramKerja\ProkerPerUnitChart;
use App\Filament\Widgets\ProgramKerja\RejectedByExecutiveDirectorWarning;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    public function getTitle(): string|Htmlable
    {
        return 'Dashboard';
    }

    public static function getNavigationLabel(): string
    {
        return 'Dashboard';
    }

    protected function getHeaderWidgets(): array
    {
        if (auth()->user()?->hasActiveRole('KEUANGAN')) {
            return [
                AccountWidget::class,
                \App\Filament\Widgets\Scorecard\ScorecardStatsWidget::class,
                \App\Filament\Widgets\Keuangan\FinanceDashboardIntroWidget::class,
                \App\Filament\Widgets\Keuangan\FinanceBudgetedEventsWidget::class,
                \App\Filament\Widgets\Keuangan\FinanceLpjApprovalWidget::class,
            ];
        }

        return [
            AccountWidget::class,
            \App\Filament\Widgets\Scorecard\ScorecardStatsWidget::class,
            RejectedByExecutiveDirectorWarning::class,
            TujuanStrategisOverviewWidget::class,
            ProkerPerUnitChart::class,
            TujuanStrategisDetailWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ExcelImportAction::make()
                ->use(DatabaseImport::class)
                ->sampleFileExcel(
                    url: url('excel/seeder'),
                    sampleButtonLabel: 'Download Sample Excel',
                    customiseActionUsing: fn(Action $action) => $action->color('secondary')
                        ->icon('heroicon-m-clipboard')
                        ->requiresConfirmation(),
                )
                ->label('Import Excel Data Seeder')
                ->modelLabel('')
                ->modalDescription('Import data ke database dari file Excel.')
                ->color('success')
                ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
        ];
    }
}
