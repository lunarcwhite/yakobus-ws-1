<?php

namespace App\Filament\Resources\BuktiPengeluarans\Pages;

use App\Filament\Resources\BuktiPengeluarans\BuktiPengeluaranResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBuktiPengeluaran extends ViewRecord
{
    protected static string $resource = BuktiPengeluaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
