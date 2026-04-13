<?php

namespace App\Filament\Resources\KategoriAktors\Pages;

use App\Filament\Resources\KategoriAktors\KategoriAktorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageKategoriAktors extends ManageRecords
{
    protected static string $resource = KategoriAktorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
