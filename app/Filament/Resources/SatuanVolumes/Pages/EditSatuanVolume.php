<?php

namespace App\Filament\Resources\SatuanVolumes\Pages;

use App\Filament\Resources\SatuanVolumes\SatuanVolumeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSatuanVolume extends EditRecord
{
    protected static string $resource = SatuanVolumeResource::class;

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
