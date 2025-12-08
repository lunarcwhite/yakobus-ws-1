<?php

namespace App\Filament\Resources\UndanganKegiatans\Pages;

use App\Filament\Resources\UndanganKegiatans\UndanganKegiatanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUndanganKegiatan extends EditRecord
{
    protected static string $resource = UndanganKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
