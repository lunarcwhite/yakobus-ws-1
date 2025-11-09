<?php

namespace App\Filament\Pages;

use App\Imports\DatabaseImport;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    protected function getHeaderWidgets(): array
    {
        return [
            AccountWidget::class,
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
