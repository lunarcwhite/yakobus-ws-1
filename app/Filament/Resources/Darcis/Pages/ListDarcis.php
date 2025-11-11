<?php

namespace App\Filament\Resources\Darcis\Pages;

use App\Filament\Resources\Darcis\DarciResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDarcis extends ListRecords
{
    protected static string $resource = DarciResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah ARCI'),
        ];
    }
}
