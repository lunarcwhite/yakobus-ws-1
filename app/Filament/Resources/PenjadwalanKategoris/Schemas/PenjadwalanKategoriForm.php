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
                    ->required(),
                TextInput::make('color')
                    ->required(),
                TextInput::make('priority')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
