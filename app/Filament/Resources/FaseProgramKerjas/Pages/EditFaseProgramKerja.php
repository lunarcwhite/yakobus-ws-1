<?php

namespace App\Filament\Resources\FaseProgramKerjas\Pages;

use App\Filament\Resources\FaseProgramKerjas\FaseProgramKerjaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFaseProgramKerja extends EditRecord
{
    protected static string $resource = FaseProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
