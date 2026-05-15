<?php

namespace App\Filament\Resources\PengajuanAnggaranDiterimas\Pages;

use App\Filament\Resources\PengajuanAnggaranDiterimas\PengajuanAnggaranDiterimaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanAnggaranDiterimas extends ListRecords
{
    protected static string $resource = PengajuanAnggaranDiterimaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
