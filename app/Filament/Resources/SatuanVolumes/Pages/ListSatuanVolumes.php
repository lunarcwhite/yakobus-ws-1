<?php

namespace App\Filament\Resources\SatuanVolumes\Pages;

use App\Filament\Resources\SatuanVolumes\SatuanVolumeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSatuanVolumes extends ListRecords
{
    protected static string $resource = SatuanVolumeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
