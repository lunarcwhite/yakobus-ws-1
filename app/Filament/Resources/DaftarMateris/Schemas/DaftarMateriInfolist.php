<?php

namespace App\Filament\Resources\DaftarMateris\Schemas;

use Dompdf\Renderer\TableCell;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\RepeatableEntry;

class DaftarMateriInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Project')->schema([
                    TextEntry::make('programKerja.nama_program_kerja')->label('Nama Project'),
                ])->columnSpanFull(),

                Section::make('Informasi Materi')
                    ->schema([
                        // Level 1: Tanggal Pelaksanaan Kegiatan
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                            ->label('Jadwal Pelaksanaan')
                            ->schema([
                                TextEntry::make('id_tanggal_pelaksanaan_kegiatan')
                                    ->label('Event')
                                    // Catatan: Jika ini ID, kamu mungkin perlu menggunakan format() 
                                    // atau merelasikannya untuk menampilkan tanggal aslinya.
                                    ->weight('bold'),

                                // Level 2: Output Kunci
                                RepeatableEntry::make('outputKunci')
                                    ->label('Daftar Output')
                                    ->schema([
                                        TextEntry::make('id_output_outcome')
                                            ->label('Output Kunci')
                                            ->color('primary')
                                            ->weight('bold'),

                                        // Level 3: Daftar Materi
                                        RepeatableEntry::make('daftarMateri')
                                            ->label('Daftar Materi')
                                            ->schema([
                                                TextEntry::make('materi')
                                                    ->label('Materi')
                                                    ->columnSpanFull(),

                                                // Level 4: Tujuan Materi
                                                RepeatableEntry::make('tujuanMateri')
                                                    ->label('Tujuan & Indikator')
                                                    ->table([
                                                        TableColumn::make('Tujuan'),
                                                        TableColumn::make('Karakter'),
                                                        TableColumn::make('Indikator'),
                                                    ])
                                                    ->schema([
                                                        TextEntry::make('tujuan')->label('Tujuan'),
                                                        TextEntry::make('karakter')->label('Karakter'),
                                                        TextEntry::make('indikator')->label('Indikator'),
                                                    ])
                                                    ->columnSpanFull(),
                                            ])
                                            ->contained(false) // Opsional: menghilangkan border berlebih agar tidak terlalu sesak
                                    ])
                                    ->contained(false)
                            ])
                    ])
                    ->columnSpanFull()
                    ->collapsible(),
            ]);
    }
}
