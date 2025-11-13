<?php

namespace App\Filament\Resources\SatuanFrekuensis\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SatuanFrekuensiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('satuan_frekuensi')
                    ->required(),
            ]);
    }
}
