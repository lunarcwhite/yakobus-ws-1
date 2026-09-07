<?php

namespace App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Schemas;

use App\Enums\Bulan;
use App\Models\HonorBinaPrestasiNonAkademik;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class HonorBinaPrestasiNonAkademikInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Honor')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('bulan')
                                ->formatStateUsing(fn($state) => Bulan::fromInt((int) $state))
                                ->label('Bulan')
                                ->badge()
                                ->color('primary'),

                            TextEntry::make('nama_kegiatan')
                                ->label('Kegiatan')
                                ->weight(FontWeight::SemiBold),

                            TextEntry::make('fee')
                                ->label('Fee Bersih per Pertemuan')
                                ->money('IDR', locale: 'id')
                                ->color('success'),
                        ]),

                        Grid::make(3)->schema([
                            TextEntry::make('organization.nama_organization')
                                ->label('Unit/Divisi')
                                ->icon('heroicon-m-building-office'),

                            TextEntry::make('nama_kelas')
                                ->label('Kelas / Kelompok')
                                ->icon('heroicon-m-academic-cap'),

                            TextEntry::make('nama_pelatih')
                                ->label('Pelatih / Guru')
                                ->icon('heroicon-m-user')
                                ->formatStateUsing(
                                    fn($state, HonorBinaPrestasiNonAkademik $record) => $record->employee?->nama ?? $record->nama_pelatih
                                ),
                        ]),
                    ])->columnSpanFull(),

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

                Section::make('Rincian Kalkulasi')
                    ->icon('heroicon-o-calculator')
                    ->columns(2)
                    ->schema([
                        Group::make([
                            TextEntry::make('total_pertemuan_calc')
                                ->label('Total Pertemuan')
                                ->state(fn(HonorBinaPrestasiNonAkademik $record) => $record->tanggal_pertemuan ? '1 kali' : '0 kali'),

                            TextEntry::make('total_transport_calc')
                                ->label('Total Transport')
                                ->money('IDR', locale: 'id')
                                ->state(fn(HonorBinaPrestasiNonAkademik $record) => $record->transport && $record->tanggal_pertemuan ? 60000 : 0),

                            TextEntry::make('total_honor_calc')
                                ->label('Total Fee (Tanpa Transport)')
                                ->money('IDR', locale: 'id')
                                ->color('gray')
                                ->state(fn(HonorBinaPrestasiNonAkademik $record) => $record->tanggal_pertemuan ? $record->fee : 0),

                            TextEntry::make('grand_total_calc')
                                ->label('TOTAL DITERIMA')
                                ->money('IDR', locale: 'id')
                                ->weight(FontWeight::Black)
                                ->color('success')
                                ->size('lg')
                                ->state(function (HonorBinaPrestasiNonAkademik $record) {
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
