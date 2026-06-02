<?php

namespace App\Filament\Resources\HonorEkskurs\Schemas;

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

                        Grid::make(2)->schema([
                            TextEntry::make('nama_program_api')
                                ->label('Program Kerja')
                                ->icon('heroicon-m-briefcase')
                                ->formatStateUsing(fn ($state, HonorEkskur $record) => $record->programKerja?->nama_program_kerja
                                    ?? $record->nama_program_api
                                ),

                            TextEntry::make('guru_pendukung_api')
                                ->label('Pelatih / Guru Pendukung')
                                ->icon('heroicon-m-user')
                                ->formatStateUsing(fn ($state, HonorEkskur $record) => $record->employee?->nama
                                    ?? $record->guru_pendukung_api
                                ),
                        ]),
                    ])->columnSpanFull(),

                // Section 2: Pertemuan
                Section::make('Pertemuan Honor')
                    ->icon('heroicon-o-calendar')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('pertemuanHonor')
                            ->label('')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('No')
                                    ->width('60px')
                                    ->alignment('center'),
                                TableColumn::make('Tanggal Pertemuan'),
                            ])
                            ->schema([
                                TextEntry::make('index')
                                    ->state(function ($component) {
                                        $item = $component->getRecord();
                                        $collection = $component->getContainer()->getParentComponent()->getState();

                                        if ($collection instanceof \Illuminate\Support\Collection) {
                                            $index = $collection->search(fn ($record) => $record->id === $item->id);

                                            return $index !== false ? $index + 1 : '-';
                                        }

                                        return '-';
                                    }),

                                // Component for "Tanggal Pertemuan"
                                TextEntry::make('tanggal_pertemuan')
                                    ->date('d F Y'),
                            ])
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
                                ->state(fn (HonorEkskur $record) => $record->pertemuanHonor->count().' kali'),

                            TextEntry::make('total_transport_calc')
                                ->label('Total Transport')
                                ->money('IDR')
                                ->state(function (HonorEkskur $record) {
                                    $count = $record->pertemuanHonor->count();

                                    return $record->transport ? ($count * 60000) : 0;
                                }),

                            TextEntry::make('total_honor_calc')
                                ->label('Total Fee (Tanpa Transport)')
                                ->money('IDR')
                                ->color('gray')
                                ->state(fn (HonorEkskur $record) => $record->pertemuanHonor->count() * $record->fee),

                            TextEntry::make('grand_total_calc')
                                ->label('TOTAL DITERIMA')
                                ->money('IDR')
                                ->weight(FontWeight::Black)
                                ->color('success')
                                ->size('lg') // Make the final total larger
                                ->state(function (HonorEkskur $record) {
                                    $count = $record->pertemuanHonor->count();
                                    $transport = $record->transport ? ($count * 60000) : 0;
                                    $fee = $count * $record->fee;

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
