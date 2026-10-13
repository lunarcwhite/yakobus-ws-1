<?php

namespace App\Filament\Resources\StatusWarnaKegiatans\Pages;

use App\Filament\Resources\StatusWarnaKegiatans\StatusWarnaKegiatanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStatusWarnaKegiatan extends EditRecord
{
    protected static string $resource = StatusWarnaKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
