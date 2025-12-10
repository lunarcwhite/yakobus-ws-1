<?php

namespace App\Filament\Resources\PenjadwalanHariPondasis\Pages;

use App\Filament\Resources\PenjadwalanHariPondasis\PenjadwalanHariPondasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenjadwalanHariPondasis extends ListRecords
{
    protected static string $resource = PenjadwalanHariPondasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Hari Penting Yayasan')->modalHeading('Tambah Hari Penting Yayasan'),
        ];
    }
}
