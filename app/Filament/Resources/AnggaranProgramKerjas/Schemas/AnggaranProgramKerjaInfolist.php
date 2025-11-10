<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AnggaranProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id_unit')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('tahun_pelajaran_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('kode_bidang'),
                TextEntry::make('nama_bidang'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
