<?php

namespace App\Filament\Resources\BuktiPengeluarans\Pages;

use App\Filament\Resources\BuktiPengeluarans\BuktiPengeluaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuktiPengeluarans extends ListRecords
{
    protected static string $resource = BuktiPengeluaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
