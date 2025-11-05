<?php

namespace App\Filament\Resources\ItemAnggarans\Pages;

use App\Filament\Resources\ItemAnggarans\ItemAnggaranResource;
use App\Models\KategoriItemAnggaran;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditItemAnggaran extends EditRecord
{
    protected static string $resource = ItemAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $kategoriItem = KategoriItemAnggaran::find($data['kategori_item_anggaran_id']);

        if ($kategoriItem) {
            $data['kode_kategori_item_anggaran'] = $kategoriItem->kode_kategori_item_anggaran;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
