<?php

namespace App\Filament\Resources\KategoriOutcomes\Pages;

use App\Filament\Resources\KategoriOutcomes\KategoriOutcomeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageKategoriOutcomes extends ManageRecords
{
    protected static string $resource = KategoriOutcomeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
