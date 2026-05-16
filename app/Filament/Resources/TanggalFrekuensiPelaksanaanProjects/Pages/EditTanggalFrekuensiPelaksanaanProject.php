<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTanggalFrekuensiPelaksanaanProject extends EditRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
