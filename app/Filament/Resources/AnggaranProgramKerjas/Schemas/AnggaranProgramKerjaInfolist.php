<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AnggaranProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Program Kerja')->schema([
                    Select::make('id_program_kerja')
                        ->label('Program Kerja')
                        ->searchable()
                        ->preload()
                        ->relationship('programKerja', 'nama_program_kerja')
                        ->required(),
                   ])->columnSpanFull(),
            ]);
    }
}
