<?php

namespace App\Filament\Resources\Kelas\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KelasInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data kelas')
                    ->hiddenLabel()
                    ->collapsible()
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('nama_kelas'),

                                TextEntry::make('jumlah_jp_per_minggu')
                                    ->numeric(),

                                TextEntry::make('durasi_per_jp')
                                    ->label('Durasi per JP (menit)')
                                    ->numeric(),
                            ])->columns(3),

                        Group::make()
                            ->schema([
                                TextEntry::make('jam_mulai_sekolah'),
                                TextEntry::make('jam_selesai_sekolah'),
                            ])->columns(2),

                        Group::make()
                            ->schema([
                                TextEntry::make('jam_efektif_mulai_pembelajaran'),
                                TextEntry::make('jam_efektif_selesai_pembelajaran'),
                            ])->columns(2),
                        RepeatableEntry::make('jamIstirahat')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Jam mulai istirahat'),
                                TableColumn::make('Jam selesai istirahat'),
                            ])
                            ->schema([
                                TextEntry::make('jam_mulai'),
                                TextEntry::make('jam_selesai'),
                            ])
                    ])
                    ->columnSpanFull()
            ]);
    }
}
