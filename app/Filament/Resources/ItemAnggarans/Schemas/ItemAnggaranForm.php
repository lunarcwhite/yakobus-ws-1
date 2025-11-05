<?php

namespace App\Filament\Resources\ItemAnggarans\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ItemAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([
                    Select::make('kategori_item_anggaran_id')->label('Kategori Item Anggaran')
                        ->searchable()
                        ->preload()

                        ->relationship('kategoriItemAnggaran', 'nama_kategori_item_anggaran'),
                    Group::make()->schema([
                        TextInput::make('kode_item_anggaran')->label('Kode')->required(),
                        TextInput::make('nama_item_anggaran')->label('Nama')->required(),
                    ])->columns(2),
                    Group::make()->schema([

                        TextInput::make('besaran'),
                        TextInput::make('satuan'),
                    ])->columns(2),
                    Textarea::make('keterangan')->rows(4),
                ])->columnSpanFull(),
            ]);
    }
}
