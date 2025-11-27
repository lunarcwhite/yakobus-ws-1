<?php

namespace App\Filament\Resources\PengajuanAnggaranDiterimas\Pages;

use App\Filament\Resources\PengajuanAnggaranDiterimas\PengajuanAnggaranDiterimaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPengajuanAnggaranDiterima extends EditRecord
{
    protected static string $resource = PengajuanAnggaranDiterimaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
