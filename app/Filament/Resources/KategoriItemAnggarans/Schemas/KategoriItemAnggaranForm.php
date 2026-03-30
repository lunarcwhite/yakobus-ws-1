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
                                TextInput::make('nama_kategori_item_anggaran')
                                    ->label('Nama Kategori')
                                    ->required(),
                                TextInput::make('max_perubahan_persen')
                                    ->label('Perubahan budget maksimal dalam persen')
                                    ->numeric()
                                    ->required(),
                            ]
                        )->columns(2),
                    ])->columnSpanFull(), // optional, can use 2 or more
            ]);
    }
}
