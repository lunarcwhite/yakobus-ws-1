<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Traits\HandlesDraftAction;
use Filament\Resources\Pages\CreateRecord;

class CreatePengajuanPencairanAnggaran extends CreateRecord
{
    use HandlesDraftAction;

    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
