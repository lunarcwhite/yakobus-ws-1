<?php

namespace App\Filament\Resources\CashIns\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CashInInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Cash In / Pengembalian')
                    ->schema([
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.nama_sub_kegiatan')
                            ->label('Project / Kegiatan')
                            ->placeholder('-'),
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.tanggal_mulai')
                            ->label('Tanggal Mulai Project')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('jumlah_yang_dikembalikan')
                            ->label('Jumlah Yang Dikembalikan')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                        TextEntry::make('jenis_pengembalian')
                            ->label('Jenis Pengembalian')
                            ->badge()
                            ->placeholder('-'),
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
