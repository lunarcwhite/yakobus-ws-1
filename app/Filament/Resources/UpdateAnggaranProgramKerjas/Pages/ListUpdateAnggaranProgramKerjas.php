<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages;

use App\Filament\Resources\UpdateAnggaranProgramKerjas\UpdateAnggaranProgramKerjaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUpdateAnggaranProgramKerjas extends ListRecords
{
    protected static string $resource = UpdateAnggaranProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
