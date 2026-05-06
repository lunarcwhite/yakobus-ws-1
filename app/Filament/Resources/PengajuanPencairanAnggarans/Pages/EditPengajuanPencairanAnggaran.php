<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Models\PengajuanAnggaranDiterima;
use App\Models\PengajuanAnggaranTransfer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPengajuanPencairanAnggaran extends EditRecord
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
