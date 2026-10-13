<?php

namespace App\Filament\Resources\StatusWarnaKegiatans\Pages;

use App\Filament\Resources\StatusWarnaKegiatans\StatusWarnaKegiatanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStatusWarnaKegiatans extends ListRecords
{
    protected static string $resource = StatusWarnaKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Status Warna'),
        ];
    }
}
