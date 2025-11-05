<?php

namespace App\Filament\Resources\KategoriItemAnggarans\Pages;

use App\Filament\Resources\KategoriItemAnggarans\KategoriItemAnggaranResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKategoriItemAnggaran extends EditRecord
{
    protected static string $resource = KategoriItemAnggaranResource::class;

    protected static ?string $title = 'Edit Kategori Item Anggaran';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
