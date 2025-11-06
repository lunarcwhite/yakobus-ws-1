<?php

namespace App\Filament\Resources\KepalaUnits\Pages;

use App\Filament\Resources\KepalaUnits\KepalaUnitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKepalaUnits extends ListRecords
{
    protected static string $resource = KepalaUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make()->label('Tambah Kepala Unit'),
        ];
    }
}
