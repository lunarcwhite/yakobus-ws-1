<?php

namespace App\Filament\Resources\PenjadwalanKategoris\Pages;

use App\Filament\Resources\PenjadwalanKategoris\PenjadwalanKategoriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenjadwalanKategoris extends ListRecords
{
    protected static string $resource = PenjadwalanKategoriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
