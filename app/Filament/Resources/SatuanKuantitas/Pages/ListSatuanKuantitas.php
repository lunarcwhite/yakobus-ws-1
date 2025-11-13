<?php

namespace App\Filament\Resources\SatuanKuantitas\Pages;

use App\Filament\Resources\SatuanKuantitas\SatuanKuantitasResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSatuanKuantitas extends ListRecords
{
    protected static string $resource = SatuanKuantitasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
