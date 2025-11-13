<?php

namespace App\Filament\Resources\SatuanFrekuensis\Pages;

use App\Filament\Resources\SatuanFrekuensis\SatuanFrekuensiResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSatuanFrekuensi extends CreateRecord
{
    protected static string $resource = SatuanFrekuensiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
