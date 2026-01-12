<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;

class PanitiaProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Project')->schema([
                    TextEntry::make('programKerja.nama_program_kerja')->label('Nama Project'),
                ])->columnSpanFull(),
                Section::make('Informasi Panitia')
                    ->schema([
                        RepeatableEntry::make('panitiaProgramKerja')
                            ->grid(2)
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('peranPanitia.peran_panitia')->label('Peran'),
                                RepeatableEntry::make('aktorPanitiaProgramKerja')
                                    ->label('Aktor')
                                    ->grid(2)
                                    ->schema([
                                        TextEntry::make('employee.nama')->hiddenLabel(),
                                        TextEntry::make('employee.job_level')->hiddenLabel(),
                                    ]),
                                RepeatableEntry::make('tugasPanitiaProgramKerja')
                                    ->label('Tugas')
                                    ->schema([
                                        TextEntry::make('tugas')
                                            ->hiddenLabel(),
                                        // TextEntry::make('tools')
                                        //     ->hiddenLabel()
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }
}
