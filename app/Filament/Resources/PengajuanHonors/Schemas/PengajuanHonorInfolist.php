<?php

namespace App\Filament\Resources\PengajuanHonors\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PengajuanHonorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id_program_kerja')
                    ->numeric(),
                TextEntry::make('id_employee')
                    ->numeric(),
                TextEntry::make('bulan')
                    ->placeholder('-'),
                TextEntry::make('kegiatan')
                    ->placeholder('-'),
                TextEntry::make('tanggal_mulai_kegiatan')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('tanggal_selesai_kegiatan')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('jumlah_frekuensi')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('id_satuan_frekuensi')
                    ->numeric(),
                TextEntry::make('anggaran_per_kegiatan')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('catatan')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
