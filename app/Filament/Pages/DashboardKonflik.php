<?php

namespace App\Filament\Pages;

use App\Livewire\ConflictMatrixWidget;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DashboardKonflik extends Page
{

    protected static ?string $navigationLabel = 'Dashboard konflik';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Dashboard konflik';
    protected string $view = 'filament.pages.dashboard-konflik';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BellAlert;

    protected function getHeaderWidgets(): array
    {
        return [
            ConflictMatrixWidget::class,
        ];
    }
}
