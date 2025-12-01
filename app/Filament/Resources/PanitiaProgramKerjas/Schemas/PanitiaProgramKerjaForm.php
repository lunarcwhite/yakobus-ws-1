<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater\TableColumn;
use Illuminate\Support\Facades\Request;

class PanitiaProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema
            ->components([
                Section::make('Program Kerja')->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->relationship('programKerja', 'nama_program_kerja')
                        ->preload()
                        ->default($recordId)
                        ->disabled($recordId !== null) 
                        ->dehydrated(true)
                        ->required(),
                ])->columnSpanFull(),
                Section::make('Peran')->schema([
                    Repeater::make('panitiaProgramKerja')
                        ->reorderable(false)
                        ->hiddenLabel()
                        ->createItemButtonLabel('Tambah Peran Panitia')
                        ->schema([
                            Select::make('id_peran_panitia')
                                ->label('Peran panitia')
                                ->relationship('peranPanitia', 'peran_panitia')
                                ->preload()
                                ->createOptionModalHeading('Tambah peran panitia')
                                ->createOptionForm([
                                    TextInput::make('peran_panitia')
                                        ->label('Peran panitia')
                                        ->required(),
                                    ])
                                ->required(),
                                    Repeater::make('aktorPanitiaProgramKerja')
                                        ->reorderable(false)
                                        ->hiddenLabel()
                                        ->label('Aktor')
                                        ->createItemButtonLabel('Tambah aktor')
                                        ->table([
                                                TableColumn::make('Nama panitia program kerja'),
                                            ])
                                        ->schema([
                                            Select::make('id_employee')
                                                ->label('Aktor')
                                                ->searchable()
                                                ->relationship('aktorPanitiaProgramKerja.employee', 'nama')
                                                ->preload()
                                        ]),
                                    Repeater::make('tugasPanitiaProgramKerja')
                                        ->reorderable(false)                 
                                        ->hiddenLabel()
                                        ->label('Tugas panitia')
                                        ->createItemButtonLabel('Tambah tugas panitia')
                                        ->table([
                                                TableColumn::make('Tugas panitia'),
                                                TableColumn::make('Tools'),
                                            ])
                                        ->schema([
                                            TextArea::make('tugas')
                                            ->rows(3),
                                            TextArea::make('tools')
                                            ->rows(3)
                                        ]),
                            ])
                ])->columnSpanFull(),
            ]);
    }
}
