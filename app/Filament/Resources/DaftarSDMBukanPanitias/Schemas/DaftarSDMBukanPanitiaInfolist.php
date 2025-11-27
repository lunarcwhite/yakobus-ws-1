<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;

class DaftarSDMBukanPanitiaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Program Kerja')->schema([
                    TextEntry::make('programKerja.nama_program_kerja')->label('Nama Program Kerja'),
                ])->columnSpanFull(),
                Section::make('Daftar SDM Non Panitia')
                    ->schema([
                        RepeatableEntry::make('daftarSDMBukanPanitia')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Peran'),
                                TableColumn::make('Tugas'),
                                TableColumn::make('Nama'),
                            ])
                            ->schema([
                               TextEntry::make('peran'),
                               TextEntry::make('tugas'),
                               TextEntry::make('employee.nama'),
                           ]) 
                        ])
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }
}
