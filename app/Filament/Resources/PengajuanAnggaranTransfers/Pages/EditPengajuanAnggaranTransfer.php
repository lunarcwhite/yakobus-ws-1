<?php

namespace App\Filament\Resources\PengajuanAnggaranTransfers\Pages;

use App\Filament\Resources\PengajuanAnggaranTransfers\PengajuanAnggaranTransferResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPengajuanAnggaranTransfer extends EditRecord
{
    protected static string $resource = PengajuanAnggaranTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
