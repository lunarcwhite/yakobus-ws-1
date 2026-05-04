<?php

namespace App\Filament\Resources\Siswas\Schemas;

use Filament\Schemas\Schema;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

class SiswaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Siswa')
                    ->schema([
                        TextEntry::make('nama_lengkap'),
                        TextEntry::make('nis')->label('NIS'),
                        TextEntry::make('jenis_kelamin')->label('Jenis Kelamin'),
                        TextEntry::make('nama_rombongan_belajar')->label('Kelas'),
                        TextEntry::make('organization.nama_organization')->label('Unit'),
                        TextEntry::make('kelas.nama_kelas')->label('Tingkat'),
                        TextEntry::make('employee.nama')->label('Wali Kelas'),
                        TextEntry::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran'),
                    ])->columns(2),
            ]);
    }
}
