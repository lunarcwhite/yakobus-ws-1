<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Anggaran\AnggaranPerBulanChart;
use App\Filament\Widgets\Anggaran\AnggaranPerKategoriChart;
use App\Filament\Widgets\Anggaran\AnggaranPerUnitChart;
use App\Filament\Widgets\Konflik\ConflictMatrixWidget;
use App\Filament\Widgets\ProgramKerjaStatsOverview;
use App\Filament\Widgets\TujuanStrategis\TujuanStrategisOverviewWidget;
use App\Filament\Widgets\TujuanStrategis\TujuanStrategisDetailWidget;
use App\Imports\DatabaseImport;
use App\Filament\Widgets\ProkerPerUnitChart;
use App\Filament\Widgets\RejectedByExecutiveDirectorWarning;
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
        return [
            RejectedByExecutiveDirectorWarning::class,
            AccountWidget::class,
            ProgramKerjaStatsOverview::class,
            ConflictMatrixWidget::class,
            TujuanStrategisOverviewWidget::class,
            ProkerPerUnitChart::class,
            TujuanStrategisDetailWidget::class,
            AnggaranPerUnitChart::class,
            AnggaranPerBulanChart::class,
            AnggaranPerKategoriChart::class,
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
