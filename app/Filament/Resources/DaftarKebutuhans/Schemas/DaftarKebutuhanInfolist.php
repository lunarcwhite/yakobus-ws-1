<?php

namespace App\Filament\Resources\DaftarKebutuhans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\RepeatableEntry;

class DaftarKebutuhanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Program Kerja')->schema([
                    TextEntry::make('programKerja.nama_program_kerja')->label('Nama Program Kerja'),
                ])->columnSpanFull(),
                Section::make('Daftar kebutuhan')->schema([
                    RepeatableEntry::make('itemAnggaran')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('nama_item_anggaran')
                                ->label('Item Anggaran'),
                            RepeatableEntry::make('daftarKebutuhan')
                                ->hiddenLabel()
                                ->schema([
                                    TextEntry::make('kebutuhan'),
                                    TextEntry::make('jumlah'),
                                    TextEntry::make('satuanKuantitas.satuan_kuantitas'),
                                    TextEntry::make('keterangan'),
                                    TextEntry::make('penyediaKebutuhan.penyedia_kebutuhan'),
                                    TextEntry::make('klasifikasiKebutuhan.klasifikasi_kebutuhan'),
                                    TextEntry::make('tanggal_mulai_dibutuhkan'),
                                    TextEntry::make('tanggal_selesai_dibutuhkan'),
                                    TextEntry::make('kategori'),
                                    TextEntry::make('aktivitas'),
                                    TextEntry::make('kelompok'),
                                ])
                                ->columns(4),
                        ]),
                ])->columnSpanFull()
                    ->collapsible(),
                // TextEntry::make('created_at')
                //     ->dateTime()
                //     ->placeholder('-'),
                // TextEntry::make('updated_at')
                //     ->dateTime()
                //     ->placeholder('-'),
            ]);
    }
}
