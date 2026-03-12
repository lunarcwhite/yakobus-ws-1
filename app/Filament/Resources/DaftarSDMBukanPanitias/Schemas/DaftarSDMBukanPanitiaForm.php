<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DaftarSDMBukanPanitiaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Program Kerja')->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->relationship('programKerja', 'nama_program_kerja')
                        ->preload()
                        ->required(),
                ])->columnSpanFull(),
                Section::make('Daftar SDM')->schema([
                    Repeater::make('daftarSDMBukanPanitia')
                        ->hiddenLabel()
                        ->reorderable(false)
                        ->createItemButtonLabel('Tambah SDM ')
                        ->table([
                            TableColumn::make('Peran'),
                            TableColumn::make('Tugas'),
                            TableColumn::make('Nama'),
                        ])
                        ->schema([
                            Textarea::make('peran')
                                ->rows(2),
                            Textarea::make('tugas')
                                ->rows(2),
                            Select::make('id_employee')
                                ->relationship('employee', 'nama')
                                ->searchable()
                                ->preload(),
                        ]),

                ])->columnSpanFull(),
            ]);
    }
}
