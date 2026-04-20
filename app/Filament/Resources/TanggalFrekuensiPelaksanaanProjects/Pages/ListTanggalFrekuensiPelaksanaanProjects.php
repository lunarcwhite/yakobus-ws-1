<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTanggalFrekuensiPelaksanaanProjects extends ListRecords
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
