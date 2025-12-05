<?php

namespace App\Filament\Resources\PenjadwalanKategoris\Pages;

use App\Filament\Resources\PenjadwalanKategoris\PenjadwalanKategoriResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPenjadwalanKategori extends EditRecord
{
    protected static string $resource = PenjadwalanKategoriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
        ];
    }
}
