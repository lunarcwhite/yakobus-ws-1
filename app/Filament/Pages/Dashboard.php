<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Keuangan\FinanceDashboardIntroWidget;
use App\Filament\Widgets\Keuangan\FinanceMonitoringStatsWidget;
use App\Filament\Widgets\Keuangan\FinanceWorkQueueWidget;
use App\Filament\Widgets\ProgramKerja\ProkerPerUnitChart;
use App\Filament\Widgets\ProgramKerja\RejectedByExecutiveDirectorWarning;
use App\Filament\Widgets\Scorecard\ScorecardStatsWidget;
use App\Filament\Widgets\TujuanStrategis\TujuanStrategisDetailWidget;
use App\Filament\Widgets\TujuanStrategis\TujuanStrategisOverviewWidget;
use App\Imports\DatabaseImport;
use App\Models\Organization;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected string $view = 'filament.pages.dashboard';

    public function getTitle(): string|Htmlable
    {
        return 'Dashboard';
    }

    public static function getNavigationLabel(): string
    {
        return 'Dashboard';
    }

    public function filtersForm(Schema $form): Schema
    {
        if (! auth()->user()?->hasActiveRole('KEUANGAN')) {
            return $form->schema([]);
        }

        return $form->schema([
            Section::make('Filter Dashboard Finance')
                ->schema([
                    Select::make('organization_id')
                        ->label('Unit / Divisi')
                        ->options(fn () => ['' => 'Semua Unit / Divisi'] + Organization::getFilterOptions())
                        ->default('')
                        ->selectablePlaceholder(false)
                        ->live(),
                ])
                ->compact(),
        ]);
    }

    protected function getHeaderWidgets(): array
    {
        if (auth()->user()?->hasActiveRole('KEUANGAN')) {
            return [
                AccountWidget::class,
                FinanceDashboardIntroWidget::class,
            ];
        }

        return [
            AccountWidget::class,
            ScorecardStatsWidget::class,
            RejectedByExecutiveDirectorWarning::class,
            TujuanStrategisOverviewWidget::class,
            ProkerPerUnitChart::class,
            TujuanStrategisDetailWidget::class,
        ];
    }

    public function getWidgets(): array
    {
        if (auth()->user()?->hasActiveRole('KEUANGAN')) {
            return [
                FinanceMonitoringStatsWidget::class,
                FinanceWorkQueueWidget::class,
            ];
        }

        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            ExcelImportAction::make()
                ->use(DatabaseImport::class)
                ->sampleFileExcel(
                    url: url('excel/seeder'),
                    sampleButtonLabel: 'Download Sample Excel',
                    customiseActionUsing: fn (Action $action) => $action->color('secondary')
                        ->icon('heroicon-m-clipboard')
                        ->requiresConfirmation(),
                )
                ->label('Import Excel Data Seeder')
                ->modelLabel('')
                ->modalDescription('Import data ke database dari file Excel.')
                ->color('success')
                ->visible(fn () => auth()->user()->hasRole('SUPER_ADMIN')),
        ];
    }
}
