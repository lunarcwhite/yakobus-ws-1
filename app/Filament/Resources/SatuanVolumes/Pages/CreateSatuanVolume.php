<?php

namespace App\Filament\Resources\SatuanVolumes\Pages;

use App\Filament\Resources\SatuanVolumes\SatuanVolumeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSatuanVolume extends CreateRecord
{
    protected static string $resource = SatuanVolumeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
