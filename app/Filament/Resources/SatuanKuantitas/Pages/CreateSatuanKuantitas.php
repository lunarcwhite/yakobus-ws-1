<?php

namespace App\Filament\Resources\SatuanKuantitas\Pages;

use App\Filament\Resources\SatuanKuantitas\SatuanKuantitasResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSatuanKuantitas extends CreateRecord
{
    protected static string $resource = SatuanKuantitasResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
