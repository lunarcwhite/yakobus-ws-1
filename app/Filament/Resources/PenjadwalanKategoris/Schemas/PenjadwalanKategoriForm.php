<?php

namespace App\Filament\Resources\PenjadwalanKategoris\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PenjadwalanKategoriForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Kategori')
                    ->required(),
                TextInput::make('contoh_kegiatan')
                    ->label('Contoh kegiatan')
                    ->required(),
                TextInput::make('color')
                    ->label('Warna')
                    ->required(),
                TextInput::make('priority')
                    ->label('Prioritas')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('sifat_waktu')
                    ->label('Sifat waktu')
                    ->required(),
            ]);
    }
}
