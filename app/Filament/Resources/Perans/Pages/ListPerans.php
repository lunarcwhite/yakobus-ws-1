<?php

namespace App\Filament\Resources\Perans\Pages;

use App\Filament\Resources\Perans\PeranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPerans extends ListRecords
{
    protected static string $resource = PeranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
