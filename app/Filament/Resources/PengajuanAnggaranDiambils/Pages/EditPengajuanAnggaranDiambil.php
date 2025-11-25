<?php

namespace App\Filament\Resources\PengajuanAnggaranDiambils\Pages;

use App\Filament\Resources\PengajuanAnggaranDiambils\PengajuanAnggaranDiambilResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPengajuanAnggaranDiambil extends EditRecord
{
    protected static string $resource = PengajuanAnggaranDiambilResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
