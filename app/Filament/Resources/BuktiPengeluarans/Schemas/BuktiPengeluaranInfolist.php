<?php

namespace App\Filament\Resources\BuktiPengeluarans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BuktiPengeluaranInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Bukti Pengeluaran')
                    ->schema([
                        TextEntry::make('no_bukti')
                            ->label('Nomor Bukti')
                            ->weight('bold')
                            ->placeholder('-'),
                        TextEntry::make('tanggal')
                            ->label('Tanggal Bukti')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Informasi Sistem')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Dibuat Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->label('Diperbarui Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                    ])->columns(2)
            ]);
    }
}
