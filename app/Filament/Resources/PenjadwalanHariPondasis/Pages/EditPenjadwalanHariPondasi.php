<?php

namespace App\Filament\Resources\PenjadwalanHariPondasis\Pages;

use App\Filament\Resources\PenjadwalanHariPondasis\PenjadwalanHariPondasiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPenjadwalanHariPondasi extends EditRecord
{
    protected static string $resource = PenjadwalanHariPondasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
