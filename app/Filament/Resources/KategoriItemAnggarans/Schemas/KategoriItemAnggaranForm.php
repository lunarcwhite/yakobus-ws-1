<?php

namespace App\Filament\Resources\KategoriItemAnggarans\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KategoriItemAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Group::make()->schema(
                            [

                                TextInput::make('kode_kategori_item_anggaran')
                                    ->unique(ignoreRecord: true)
                                    ->required()
                                    ->label('Kode Kategori'),
                                TextInput::make('nama_kategori_item_anggaran')
                                    ->label('Nama Kategori')
                                    ->required(),
                            ]
                        )->columns(2),
                        Textarea::make('keterangan')
                            ->rows(4)
                            ->label('Keterangan'),

                    ])->columnSpanFull(), // optional, can use 2 or more
            ]);
    }
}
