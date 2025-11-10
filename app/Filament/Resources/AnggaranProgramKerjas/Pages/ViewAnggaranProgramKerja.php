<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAnggaranProgramKerja extends ViewRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
