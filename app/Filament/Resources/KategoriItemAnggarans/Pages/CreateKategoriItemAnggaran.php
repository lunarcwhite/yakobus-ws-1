<?php

namespace App\Filament\Resources\KategoriItemAnggarans\Pages;

use App\Filament\Resources\KategoriItemAnggarans\KategoriItemAnggaranResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKategoriItemAnggaran extends CreateRecord
{
    protected static string $resource = KategoriItemAnggaranResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
