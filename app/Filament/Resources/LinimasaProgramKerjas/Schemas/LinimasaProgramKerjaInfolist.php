<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Schemas\Components\Group;

class LinimasaProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Program Kerja')->schema([
                    TextEntry::make('aktivitasKunci.faseProgramKerja.programKerja.nama_program_kerja')->label('Nama Program Kerja'),
                ])->columnSpanFull(),
                Section::make('Informasi Linimasa')
                    ->collapsed()
                    ->schema([
                        RepeatableEntry::make('faseProgramKerja')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('faseAktifitas.fase')->label('Fase'),
                                RepeatableEntry::make('aktivitasKunci')
                                    ->hiddenLabel()
                                    ->schema([
                                        Group::make([
                                            TextEntry::make('aktivitas_kunci')->label('Aktifitas kunci'),
                                            TextEntry::make('output_aktivitas')->label('Output aktivitas'),
                                        ])->columns(2),
                                        RepeatableEntry::make('linimasaProgramKerja')
                                            ->label('Linimasa kegiatan dari aktivitas kunci')
                                            ->table([
                                                TableColumn::make('Kegiatan'),
                                                TableColumn::make('PIC'),
                                                TableColumn::make('Rencana mulai'),
                                                TableColumn::make('Rencana selesai'),
                                            ])
                                            ->schema([
                                                TextEntry::make('kegiatan'),
                                                TextEntry::make('employee.nama'),
                                                TextEntry::make('rencana_mulai'),
                                                TextEntry::make('rencana_selesai'),
                                            ])
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }
}
