<?php

namespace App\Filament\Resources\FaseAktifitas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FaseAktifitasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('fase')
                    ->required(),
            ]);
    }
}
