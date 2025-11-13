<?php

namespace App\Filament\Resources\RealisasiAnggarans\Pages;

use App\Filament\Resources\RealisasiAnggarans\RealisasiAnggaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRealisasiAnggarans extends ListRecords
{
    protected static string $resource = RealisasiAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Bulan Pelaporan LPJ'),
        ];
    }
}
