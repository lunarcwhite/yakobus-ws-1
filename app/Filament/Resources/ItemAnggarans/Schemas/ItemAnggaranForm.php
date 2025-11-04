<?php

namespace App\Filament\Resources\ItemAnggarans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ItemAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kode_kategori_item_anggaran'),
                TextInput::make('nama_item_anggaran'),
                TextInput::make('besaran'),
                TextInput::make('satuan'),
                TextInput::make('keterangan'),
            ]);
    }
}
