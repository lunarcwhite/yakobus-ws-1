<?php

namespace App\Filament\Resources\FaseAktifitas\Pages;

use App\Filament\Resources\FaseAktifitas\FaseAktifitasResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFaseAktifitas extends ListRecords
{
    protected static string $resource = FaseAktifitasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Fase Aktifitas'),
        ];
    }
}
