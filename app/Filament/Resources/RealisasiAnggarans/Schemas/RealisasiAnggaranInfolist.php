<?php

namespace App\Filament\Resources\RealisasiAnggarans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class RealisasiAnggaranInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id_program_kerja')
                    ->numeric(),
                TextEntry::make('id_item_anggaran')
                    ->numeric(),
                TextEntry::make('id_bulan_pelaporan_lpj')
                    ->numeric(),
                TextEntry::make('keterangan')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('q1_kuantitas')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('satuan_kuantitas')
                    ->placeholder('-'),
                TextEntry::make('q2_frekuensi')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('satuan_frekuensi')
                    ->placeholder('-'),
                TextEntry::make('q3_volume')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('satuan_volume')
                    ->placeholder('-'),
                TextEntry::make('jumlah_q1_q2_q3')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('harga_satuan')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('total')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
