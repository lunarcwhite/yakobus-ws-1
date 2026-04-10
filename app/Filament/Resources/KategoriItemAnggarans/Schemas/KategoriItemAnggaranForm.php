<?php

namespace App\Filament\Resources\KategoriItemAnggarans\Schemas;

use Filament\Forms\Components\Select;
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
                                TextInput::make('nama_kategori_item_anggaran')
                                    ->label('Nama Kategori')
                                    ->required(),
                                TextInput::make('max_perubahan_persen')
                                    ->label('Perubahan budget maksimal dalam persen')
                                    ->numeric()
                                    ->required(),
                            ]
                        )->columns(2),
                        Group::make()
                            ->schema(
                                [
                                    Select::make('id_satuan_kuantitas')
                                        ->label('Default satuan kuantitas')
                                        ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                        ->preload()
                                        ->required(),
                                    Select::make('id_satuan_frekuensi')
                                        ->label('Default satuan frekuensi')
                                        ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                                        ->preload()
                                        ->required(),
                                    Select::make('id_satuan_volume')
                                        ->label('Default satuan volume')
                                        ->relationship('satuanVolume', 'satuan_volume')
                                        ->preload()
                                        ->required(),
                                ]
                            )->columns(3),
                    ])->columnSpanFull(), // optional, can use 2 or more
            ]);
    }
}
