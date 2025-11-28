<?php

namespace App\Filament\Resources\FaseProgramKerjas\Schemas;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Schema;

class FaseProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('rencana_mulai')
                    ->label('Rencana Mulai')
                    ->required(),
                DatePicker::make('rencana_selesai')
                    ->label('Rencana Selesai')
                    ->required(),
                DatePicker::make('aktual_selesai')
                    ->label('Aktual Selesai'),
                Checkbox::make('selesai')
                    ->label('Sudah Selesai?'),
            ])->columns(3);
    }
}
