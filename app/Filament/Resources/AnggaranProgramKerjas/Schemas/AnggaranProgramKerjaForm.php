<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AnggaranProgramKerjaForm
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
