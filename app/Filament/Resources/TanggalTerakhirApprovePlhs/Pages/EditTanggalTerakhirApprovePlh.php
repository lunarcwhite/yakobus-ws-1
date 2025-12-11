<?php

namespace App\Filament\Resources\TanggalTerakhirApprovePlhs\Pages;

use App\Filament\Resources\TanggalTerakhirApprovePlhs\TanggalTerakhirApprovePlhResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTanggalTerakhirApprovePlh extends EditRecord
{
    protected static string $resource = TanggalTerakhirApprovePlhResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
