<?php

namespace App\Filament\Resources\Bidangs\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BidangForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([
                    Group::make()->schema([
                        Select::make('id_unit')
                            ->relationship('unit', 'nama_organization')
                            ->preload()
                            ->searchable(),
                        Select::make('tahun_pelajaran_id')
                            ->label('Tahun Pelajaran')
                            ->searchable()
                            ->preload()
                            ->relationship('tahunPelajaran', 'tahun_pelajaran'),
                    ])->columns(2),
                    TextInput::make('nama_bidang')->label('Nama')->required(),
                ])->columnSpanFull(),

            ]);
    }
}
