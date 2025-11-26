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
                Section::make('Informasi Program Kerja')->schema([
                    TextEntry::make('programKerja.nama_program_kerja')->label('Nama Program Kerja'),
                ])->columnSpanFull(),
                Section::make('Informasi Panitia')
                    ->schema([
                        RepeatableEntry::make('panitiaProgramKerja')
                            ->grid(2)
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('peranPanitia.peran_panitia')->label('Peran'),
                                RepeatableEntry::make('aktorPanitiaProgramKerja')
                                ->grid(2)
                                ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('employee.nama')->label('Aktor'),
                                        TextEntry::make('employee.job_level')->hiddenLabel(),
                                    ]),
                                RepeatableEntry::make('tugasPanitiaProgramKerja')
                                ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('tugas')
                                        ->hiddenLabel(),
                                        TextEntry::make('tools')
                                        ->hiddenLabel()
                                    ]),
                            ])
                            ->columnSpanFull(),
                        ])
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }
}
