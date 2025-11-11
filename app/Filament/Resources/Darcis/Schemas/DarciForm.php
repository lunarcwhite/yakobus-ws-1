<?php

namespace App\Filament\Resources\Darcis\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DarciForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('darci')
                    ->label('RACI')
                    ->required(),
            ]);
    }
}
