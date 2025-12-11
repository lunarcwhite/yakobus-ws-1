<?php

namespace App\Filament\Resources\TanggalTerakhirApprovePlhs\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Schema;

class TanggalTerakhirApprovePlhForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DateTimePicker::make('tanggal')
                    ->columnSpanFull()
                    ->required(),
            ]);
    }
}
