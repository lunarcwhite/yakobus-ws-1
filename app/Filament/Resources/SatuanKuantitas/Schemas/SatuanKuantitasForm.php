<?php

namespace App\Filament\Resources\SatuanKuantitas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SatuanKuantitasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('satuan_kuantitas')
                    ->required(),
            ]);
    }
}
