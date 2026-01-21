<?php

namespace App\Filament\Resources\ItemAnggarans\Pages;

use App\Filament\Resources\ItemAnggarans\ItemAnggaranResource;
use App\Models\KategoriItemAnggaran;
use Filament\Resources\Pages\CreateRecord;

class CreateItemAnggaran extends CreateRecord
{
    protected static string $resource = ItemAnggaranResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
