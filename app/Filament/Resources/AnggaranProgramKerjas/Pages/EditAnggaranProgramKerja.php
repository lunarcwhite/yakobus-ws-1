<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAnggaranProgramKerja extends EditRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
