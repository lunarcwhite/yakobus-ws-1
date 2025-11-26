<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPanitiaProgramKerjas extends ListRecords
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
