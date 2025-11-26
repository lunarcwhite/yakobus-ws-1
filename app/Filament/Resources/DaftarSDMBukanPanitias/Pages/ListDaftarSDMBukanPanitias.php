<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias\Pages;

use App\Filament\Resources\DaftarSDMBukanPanitias\DaftarSDMBukanPanitiaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDaftarSDMBukanPanitias extends ListRecords
{
    protected static string $resource = DaftarSDMBukanPanitiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat daftar'),
        ];
    }
}
