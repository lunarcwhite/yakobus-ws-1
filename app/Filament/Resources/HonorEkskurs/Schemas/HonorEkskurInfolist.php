<?php

namespace App\Filament\Resources\HonorEkskurs\Schemas;

use App\Enums\Bulan;
use App\Models\HonorEkskur;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class HonorEkskurInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Section 1: Main Information
                Section::make('Detail Honor')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('bulan')
                                ->formatStateUsing(fn($state) => Bulan::from($state)->getLabel())
                                ->label('Bulan')
                                ->badge() // Adding badge to make the month pop out
                                ->color('primary'),

                            TextEntry::make('ekstrakurikuler')
                                ->label('Ekstrakurikuler')
                                ->weight(FontWeight::SemiBold),

                            TextEntry::make('fee')
                                ->label('Fee Bersih per Pertemuan')
                                ->money('IDR')
                                ->color('success'),
                        ]),

                        Grid::make(3)->schema([
                            TextEntry::make('unit')
                                ->label('Unit/Divisi')
                                ->icon('heroicon-m-building-office'),
                            TextEntry::make('nama_program_api')
                                ->label('Project')
                                ->icon('heroicon-m-briefcase')
                                ->formatStateUsing(
                                    fn($state, HonorEkskur $record) => $record->programKerja?->nama_program_kerja
                                        ?? $record->nama_program_api
                                ),

                            TextEntry::make('guru_pendukung_api')
                                ->label('Pelatih / Guru Pendukung')
                                ->icon('heroicon-m-user')
                                ->formatStateUsing(
                                    fn($state, HonorEkskur $record) => $record->employee?->nama
                                        ?? $record->guru_pendukung_api
                                ),
                        ]),
                    ])->columnSpanFull(),

                // Section 2: Pertemuan
                Section::make('Pertemuan Honor')
                    ->icon('heroicon-o-calendar')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('tanggal_pertemuan')
                            ->label('Tanggal Pertemuan')
                            ->hiddenLabel()
                            ->formatStateUsing(function ($state, $record) {
                                if (!$state) return 'Belum ada pertemuan';
                                $formatted = \Carbon\Carbon::parse($state)->translatedFormat('d F Y');
                                return $record->waktu_pertemuan ? "{$formatted} ({$record->waktu_pertemuan})" : $formatted;
                            })
                            ->placeholder('Belum ada pertemuan')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                // Section 3: Rincian Kalkulasi
                Section::make('Rincian Kalkulasi')
                    ->icon('heroicon-o-calculator')
                    ->columns(2)
                    ->schema([
                        Group::make([
                            TextEntry::make('total_pertemuan_calc')
                                ->label('Total Pertemuan')
                                ->state(function (HonorEkskur $record) {
                                    return $record->tanggal_pertemuan ? '1 kali' : '0 kali';
                                }),

                            TextEntry::make('total_transport_calc')
                                ->label('Total Transport')
                                ->money('IDR')
                                ->state(function (HonorEkskur $record) {
                                    return $record->transport && $record->tanggal_pertemuan ? 60000 : 0;
                                }),

                            TextEntry::make('total_honor_calc')
                                ->label('Total Fee (Tanpa Transport)')
                                ->money('IDR')
                                ->color('gray')
                                ->state(function (HonorEkskur $record) {
                                    return $record->tanggal_pertemuan ? $record->fee : 0;
                                }),

                            TextEntry::make('grand_total_calc')
                                ->label('TOTAL DITERIMA')
                                ->money('IDR')
                                ->weight(FontWeight::Black)
                                ->color('success')
                                ->size('lg') // Make the final total larger
                                ->state(function (HonorEkskur $record) {
                                    $transport = $record->transport && $record->tanggal_pertemuan ? 60000 : 0;
                                    $fee = $record->tanggal_pertemuan ? $record->fee : 0;
                                    return $transport + $fee;
                                }),
                        ]),

                        Group::make([
                            IconEntry::make('transport')
                                ->label('Ada Transport?')
                                ->boolean()
                                ->trueColor('success')
                                ->falseColor('danger'),

                            TextEntry::make('catatan')
                                ->label('Catatan')
                                ->placeholder('Tidak ada catatan')
                                ->markdown(),
                        ]),

                    ])
                    ->columnSpanFull(),

                // Section 4: Timestamps (Footer)
                Section::make()
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('created_at')
                                ->label('Dibuat Pada')
                                ->dateTime()
                                ->color('gray'),
                            TextEntry::make('updated_at')
                                ->label('Terakhir Diubah')
                                ->dateTime()
                                ->color('gray'),
                        ]),
                    ])->compact(),
            ]);
    }
}
