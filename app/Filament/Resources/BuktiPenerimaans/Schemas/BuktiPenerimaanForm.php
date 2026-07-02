<?php

namespace App\Filament\Resources\BuktiPenerimaans\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BuktiPenerimaanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Bukti Penerimaan')
                    ->schema([
                        TextInput::make('no_bukti')
                            ->label('Nomor Bukti')
                            ->placeholder('Otomatis dibuat jika dikosongkan')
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
                            ->label('Total Jumlah')
                            ->content(function ($record) {
                                if (!$record) return 'Rp 0';
                                $total = (float) $record->cashIns()->sum('jumlah_yang_dikembalikan');
                                return 'Rp ' . number_format($total, 0, ',', '.');
                            }),
                        Placeholder::make('terbilang')
                            ->label('Terbilang')
                            ->content(function ($record) {
                                if (!$record) return '-';
                                $total = (float) $record->cashIns()->sum('jumlah_yang_dikembalikan');
                                if ($total <= 0) return 'NOL RUPIAH';
                                return \App\Utils\Formater\FormatTerbilang::make($total) . ' RUPIAH';
                            })
                            ->columnSpanFull(),
                    ])->columns(2)
            ]);
    }
}
