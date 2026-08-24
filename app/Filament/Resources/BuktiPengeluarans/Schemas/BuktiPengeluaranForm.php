<?php

namespace App\Filament\Resources\BuktiPengeluarans\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BuktiPengeluaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Bukti Pengeluaran')
                    ->schema([
                        TextInput::make('no_bukti')
                            ->label('Nomor Bukti')
                            ->placeholder('Otomatis dibuat jika dikosongkan (BKK/...)')
                            ->maxLength(255),
                        DatePicker::make('tanggal')
                            ->label('Tanggal Bukti')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->default(now())
                            ->required(),
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('Masukkan keterangan tambahan jika ada')
                            ->columnSpanFull(),
                    ]),
                Section::make('Total Jumlah dan Terbilang')
                    ->schema([
                        Placeholder::make('total_jumlah')
                            ->label('Total Pengeluaran')
                            ->content(function ($record) {
                                if (!$record) return 'Rp 0';
                                $total = (float) $record->defisits()->sum('jumlah_defisit');
                                return 'Rp ' . number_format($total, 0, ',', '.');
                            }),
                        Placeholder::make('terbilang')
                            ->label('Terbilang')
                            ->content(function ($record) {
                                if (!$record) return '-';
                                $total = (float) $record->defisits()->sum('jumlah_defisit');
                                if ($total <= 0) return 'NOL RUPIAH';
                                return \App\Utils\Formater\FormatTerbilang::make($total) . ' RUPIAH';
                            })
                            ->columnSpanFull(),
                    ])->columns(2)
            ]);
    }
}
