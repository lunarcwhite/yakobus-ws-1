<?php

namespace App\Filament\Resources\BuktiPenerimaans\Pages;

use App\Filament\Resources\BuktiPenerimaans\BuktiPenerimaanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuktiPenerimaans extends ListRecords
{
    protected static string $resource = BuktiPenerimaanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
