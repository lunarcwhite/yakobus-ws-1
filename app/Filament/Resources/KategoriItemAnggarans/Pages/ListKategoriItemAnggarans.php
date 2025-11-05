<?php

namespace App\Filament\Resources\KategoriItemAnggarans\Pages;

use App\Filament\Resources\KategoriItemAnggarans\KategoriItemAnggaranResource;
use App\Imports\DatabaseImport;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKategoriItemAnggarans extends ListRecords
{
    protected static string $resource = KategoriItemAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [

           
            CreateAction::make()
                ->label('Tambah Kategori Item Anggaran'),
        ];
    }
}
