<?php

namespace App\Filament\Resources\KlasifikasiKebutuhans\Pages;

use App\Filament\Resources\KlasifikasiKebutuhans\KlasifikasiKebutuhanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageKlasifikasiKebutuhans extends ManageRecords
{
    protected static string $resource = KlasifikasiKebutuhanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
