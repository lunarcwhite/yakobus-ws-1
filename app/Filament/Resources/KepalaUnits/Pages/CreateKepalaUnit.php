<?php

namespace App\Filament\Resources\KepalaUnits\Pages;

use App\Filament\Resources\KepalaUnits\KepalaUnitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKepalaUnit extends CreateRecord
{
    protected static string $resource = KepalaUnitResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
