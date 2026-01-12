<?php

namespace App\Filament\Resources\DaftarMateris\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;

class DaftarMateriInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Project')->schema([
                    TextEntry::make('programKerja.nama_program_kerja')->label('Nama Project'),
                ])->columnSpanFull(),
                Section::make('Informasi Materi')
                    ->schema([
                        RepeatableEntry::make('outputOutcome')
                            ->schema([
                                TextEntry::make('id_output_outcome')->label('Output Kunci'),
                                RepeatableEntry::make('daftarMateri')
                                    ->table([
                                        TableColumn::make('Materi'),
                                        TableColumn::make('Tujuan'),
                                        TableColumn::make('Keterangan'),
                                    ])
                                    ->schema([
                                        TextEntry::make('materi')->label('Materi'),
                                        TextEntry::make('tujuan')->label('Tujuan'),
                                        TextEntry::make('keterangan')->label('Keterangan'),
                                    ])
                            ])
                    ])
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }
}
