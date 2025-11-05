<?php

namespace App\Filament\Resources\ItemAnggarans\Pages;

use App\Filament\Resources\ItemAnggarans\ItemAnggaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListItemAnggarans extends ListRecords
{
    protected static string $resource = ItemAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Item Anggaran'),
        ];
    }
}
