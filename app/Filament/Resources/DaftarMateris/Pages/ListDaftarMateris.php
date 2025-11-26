<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDaftarMateris extends ListRecords
{
    protected static string $resource = DaftarMateriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat materi'),
        ];
    }
}
