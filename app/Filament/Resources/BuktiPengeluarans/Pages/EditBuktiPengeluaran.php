<?php

namespace App\Filament\Resources\BuktiPengeluarans\Pages;

use App\Filament\Resources\BuktiPengeluarans\BuktiPengeluaranResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBuktiPengeluaran extends EditRecord
{
    protected static string $resource = BuktiPengeluaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
