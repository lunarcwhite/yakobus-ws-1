<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Pages;

use App\Filament\Resources\PerencanaanProgramKerjas\PerencanaanProgramKerjaResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPerencanaanProgramKerja extends EditRecord
{
    protected static string $resource = PerencanaanProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
