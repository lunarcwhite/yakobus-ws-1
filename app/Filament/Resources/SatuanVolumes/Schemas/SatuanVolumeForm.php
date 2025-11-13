<?php

namespace App\Filament\Resources\SatuanVolumes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SatuanVolumeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('satuan_volume')
                    ->required(),
            ]);
    }
}
