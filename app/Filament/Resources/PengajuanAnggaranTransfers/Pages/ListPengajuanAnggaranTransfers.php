<?php

namespace App\Filament\Resources\PengajuanAnggaranTransfers\Pages;

use App\Filament\Resources\PengajuanAnggaranTransfers\PengajuanAnggaranTransferResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanAnggaranTransfers extends ListRecords
{
    protected static string $resource = PengajuanAnggaranTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
