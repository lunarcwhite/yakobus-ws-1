<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Pages;

use App\Filament\Resources\PerencanaanProgramKerjas\PerencanaanProgramKerjaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use App\Filament\Resources\PerencanaanProgramKerjas\Widgets\PerencanaanProgramKerjaWidget;

class ViewPerencanaanProgramKerja extends ViewRecord
{
    protected static string $resource = PerencanaanProgramKerjaResource::class;

    protected static ?string $title = 'Lihat Perencanaan Project';


    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            PerencanaanProgramKerjaWidget::class,
        ];
    }
}
