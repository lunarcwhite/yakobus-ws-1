<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Pages;

use App\Filament\Resources\PerencanaanProgramKerjas\PerencanaanProgramKerjaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPerencanaanProgramKerjas extends ListRecords
{
    protected static string $resource = PerencanaanProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
