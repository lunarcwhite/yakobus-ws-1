<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PerencanaanProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Program Kerja')
                ->schema([
                    TextEntry::make('nama_program_kerja')->hiddenLabel(),
                ])->columnSpanFull(),
                Section::make('Informasi Program Kerja')
                ->collapsed()
                ->schema([
                    Group::make()->schema([
                        TextEntry::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran'),
                        TextEntry::make('bidang.nama_bidang')->label('Bidang'),
                        TextEntry::make('organization.nama_organization')->label('Unit'),
                    ])->columns(3),
                    Group::make()->schema([
                        TextEntry::make('kode_program_kerja')->label('Kode Program Kerja'),
                        TextEntry::make('kriteria_sasaran_peserta')->label('Kriteria Sasaran Peserta'),
                    ])->columns(3),
                    Group::make()->schema([
                        TextEntry::make('latar_belakang_kebutuhan_isu')
                            ->label('Latar Belakang Kebutuhan / Isu'),
                        TextEntry::make('tanggal_mulai_rentang_program')
                            ->label('Tanggal Mulai Rentang Program')
                            ->date(),
                        TextEntry::make('tanggal_selesai_rentang_program')
                            ->label('Tanggal Selesai Rentang Program')
                            ->date(),
                    ])->columns(3),
                    TextEntry::make('latar_belakang_konteks')
                        ->label('Latar Belakang Konteks')
                        ->columnSpanFull(),
                ])->columnSpanFull(),
            ]);
    }
}
