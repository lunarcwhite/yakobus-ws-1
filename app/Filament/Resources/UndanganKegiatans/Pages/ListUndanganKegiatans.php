<?php

namespace App\Filament\Resources\UndanganKegiatans\Pages;

use App\Filament\Resources\UndanganKegiatans\UndanganKegiatanResource;
use Filament\Resources\Pages\ListRecords;

class ListUndanganKegiatans extends ListRecords
{
    protected static string $resource = UndanganKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
