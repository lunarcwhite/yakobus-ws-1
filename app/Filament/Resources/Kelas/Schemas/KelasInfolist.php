<?php

namespace App\Filament\Resources\Kelas\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Carbon;

class KelasInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // --- SECTION 1: HEADER INFO ---
                Section::make()
                    ->schema([

                        TextEntry::make('nama_kelas')
                            ->label('Kelas')
                            ->weight(FontWeight::Bold)
                            ->size('lg')
                            ->icon('heroicon-m-academic-cap'),

                        TextEntry::make('durasi_per_jp') // Assuming relationship
                            ->label('Durasi per JP (Menit)d')
                            ->weight(FontWeight::Bold)
                            ->size('lg'),

                        TextEntry::make('jumlah_jp_per_minggu') // Assuming relationship
                            ->label('Jumlah JP per Minggu')
                            ->weight(FontWeight::Bold)
                            ->size('lg'),

                    ])
                    ->columns(3)
                    ->columnSpan(1),

                // --- SECTION 2: WEEKLY SCHEDULE ---
                Section::make('Jadwal Pembelajaran')
                    ->description('Detail jam operasional dan istirahat per hari')
                    ->icon('heroicon-o-calendar-days')
                    ->schema([

                        RepeatableEntry::make('penjadwalanKelas')
                            ->hiddenLabel()
                            ->contained(false) // Removes the outer border for a cleaner look
                            ->schema([
                                // Create a card for each Day
                                Section::make(fn ($record) => $record->nama_hari)
                                    ->collapsible()
                                    ->compact()
                                    ->icon('heroicon-m-calendar')
                                    ->headerActions([
                                        // Optional: Badge in the header showing total duration
                                        // \Filament\Infolists\Components\Actions\Action::make('durasi')
                                        //    ->label(fn($record) => $record->durasi_per_jp . ' Menit/JP')
                                        //    ->badge()
                                    ])
                                    ->schema([
                                        Grid::make(2)->schema([

                                            // COLUMN 1: School Hours
                                            Group::make([
                                                TextEntry::make('jam_sekolah')
                                                    ->label('Jam Sekolah')
                                                    ->icon('heroicon-m-building-library')
                                                    ->weight(FontWeight::SemiBold)
                                                    ->state(fn ($record) => Carbon::parse($record->jam_mulai_sekolah)->format('H:i').' - '.
                                                        Carbon::parse($record->jam_selesai_sekolah)->format('H:i')
                                                    ),

                                                TextEntry::make('jam_efektif')
                                                    ->label('Jam Efektif Belajar')
                                                    ->icon('heroicon-m-book-open')
                                                    ->color('gray')
                                                    ->state(fn ($record) => ($record->jam_efektif_mulai_pembelajaran && $record->jam_efektif_selesai_pembelajaran)
                                                        ? Carbon::parse($record->jam_efektif_mulai_pembelajaran)->format('H:i').' - '.
                                                          Carbon::parse($record->jam_efektif_selesai_pembelajaran)->format('H:i')
                                                        : '-'
                                                    ),
                                            ]),

                                            // COLUMN 3: Breaks (Nested List)
                                            Group::make([
                                                TextEntry::make('LabelIstirahat')
                                                    ->label('Jam Istirahat')
                                                    ->hidden(fn ($record) => $record->jamIstirahat->isEmpty()),

                                                RepeatableEntry::make('jamIstirahat')
                                                    ->hiddenLabel()
                                                    ->contained(false)
                                                    ->schema([
                                                        TextEntry::make('waktu_istirahat')
                                                            ->hiddenLabel()
                                                            ->icon('heroicon-m-pause')
                                                            ->color('warning')
                                                            ->size('sm')
                                                            ->state(fn ($record) => Carbon::parse($record->jam_mulai)->format('H:i').' - '.
                                                                Carbon::parse($record->jam_selesai)->format('H:i')
                                                            ),
                                                    ])
                                                    ->grid(1), // Stack breaks vertically
                                            ]),
                                        ]),
                                    ]),
                            ]),

                    ]),
            ])->columns(1);
    }
}
