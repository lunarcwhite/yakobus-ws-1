<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDaftarKebutuhans extends ListRecords
{
    protected static string $resource = DaftarKebutuhanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
