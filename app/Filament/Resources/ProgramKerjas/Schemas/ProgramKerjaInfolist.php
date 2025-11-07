<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id_tahun_pelajaran')
                    ->numeric(),
                TextEntry::make('id_bidang')
                    ->numeric(),
                TextEntry::make('id_organization')
                    ->numeric(),
                TextEntry::make('kode_program_kerja'),
                TextEntry::make('nama_program_kerja'),
                TextEntry::make('latar_belakang_kebutuhan_isu')
                    ->columnSpanFull(),
                TextEntry::make('latar_belakang_konteks')
                    ->columnSpanFull(),
                TextEntry::make('tanggal_mulai_rentang_program')
                    ->date(),
                TextEntry::make('tanggal_selesai_rentang_program')
                    ->date(),
                TextEntry::make('kriteria_sasaran_peserta'),
                TextEntry::make('keterangan')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('status_approval')
                    ->numeric(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
