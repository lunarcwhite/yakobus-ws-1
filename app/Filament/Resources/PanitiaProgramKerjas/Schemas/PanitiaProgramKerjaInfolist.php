<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PanitiaProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // Section 1: Informasi Project
                Section::make('Informasi Project')
                    ->description('Detail utama dari program kerja yang dilaksanakan.')
                    ->schema([
                        TextEntry::make('programKerja.nama_program_kerja')
                            ->label('Nama Project')
                            ->weight('bold')
                            ->color('primary'),
                    ])
                    ->columnSpanFull(),

                // Section 2: Informasi Panitia (Nested)
                Section::make('Informasi Panitia & Jadwal')
                    ->description('Daftar kepanitiaan berdasarkan tanggal pelaksanaan kegiatan.')
                    ->schema([

                        // Level 1: Tanggal Pelaksanaan
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                            ->hiddenLabel()
                            ->contained(false) // Menghilangkan border luar agar lebih clean
                            ->schema([

                                // Ganti 'tanggal.nama_tanggal' dengan relasi tanggal yang sesuai di Model kamu
                                TextEntry::make('id_tanggal_pelaksanaan_kegiatan')
                                    ->label('Event')
                                    ->badge()
                                    ->color('success')
                                    ->icon('heroicon-m-calendar'),

                                // Level 2: Kepanitiaan di dalam tanggal tersebut
                                RepeatableEntry::make('panitiaProgramKerja')
                                    ->hiddenLabel()
                                    ->contained(true)
                                    ->schema([

                                        TextEntry::make('peranPanitia.peran_panitia')
                                            ->label('Peran')
                                            ->weight('bold')
                                            ->icon('heroicon-m-identification'),

                                        // Membagi Aktor dan Tugas menjadi 2 kolom agar sejajar dan rapi
                                        Grid::make(2)->schema([

                                            // Level 3: Aktor
                                            RepeatableEntry::make('aktorPanitiaProgramKerja')
                                                ->label('Anggota Tim')
                                                ->schema([
                                                    TextEntry::make('employee.nama')
                                                        ->hiddenLabel()
                                                        ->icon('heroicon-m-user'),
                                                ])
                                                ->grid(1)
                                                ->columnSpan(1),

                                            // Level 3: Tugas
                                            RepeatableEntry::make('tugasPanitiaProgramKerja')
                                                ->label('Tugas & Tools')
                                                ->schema([
                                                    TextEntry::make('tugas')
                                                        ->hiddenLabel()
                                                        ->icon('heroicon-m-check-circle'),
                                                ])
                                                ->grid(1)
                                                ->columnSpan(1),

                                        ]),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),
            ]);
    }
}
