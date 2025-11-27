<?php

namespace App\Filament\Resources\PengajuanAnggaranDiambils\Pages;

use App\Filament\Resources\PengajuanAnggaranDiambils\PengajuanAnggaranDiambilResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanAnggaranDiambils extends ListRecords
{
    protected static string $resource = PengajuanAnggaranDiambilResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
