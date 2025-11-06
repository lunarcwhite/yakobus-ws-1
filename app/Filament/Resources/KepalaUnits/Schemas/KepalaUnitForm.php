<?php

namespace App\Filament\Resources\KepalaUnits\Schemas;

use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KepalaUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([

                    Select::make('id_organization')
                        ->label('Unit')
                        ->searchable()
                        ->preload()
                        ->relationship('organization', 'nama_organization'),

                    Select::make('id_employee')
                        ->searchable()
                        ->preload()
                        
                        ->relationship('employee', 'nama')
                        ->label('Pegawai'),

                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
