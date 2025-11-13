<?php

namespace App\Filament\Resources\SatuanFrekuensis\Pages;

use App\Filament\Resources\SatuanFrekuensis\SatuanFrekuensiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSatuanFrekuensis extends ListRecords
{
    protected static string $resource = SatuanFrekuensiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
