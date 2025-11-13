<?php

namespace App\Filament\Resources\SatuanFrekuensis\Pages;

use App\Filament\Resources\SatuanFrekuensis\SatuanFrekuensiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSatuanFrekuensi extends EditRecord
{
    protected static string $resource = SatuanFrekuensiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
