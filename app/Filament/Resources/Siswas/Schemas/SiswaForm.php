<?php

namespace App\Filament\Resources\Siswas\Schemas;

use Filament\Schemas\Schema;
use App\Models\Employee;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\TahunPelajaran;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class SiswaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Siswa')
                    ->schema([
                        TextInput::make('nama_lengkap')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('nis')
                            ->label('NIS')
                            ->required()
                            ->unique('siswas', 'nis', ignoreRecord: true),
                        Select::make('jenis_kelamin')
                            ->options([
                                'L' => 'Laki-laki',
                                'P' => 'Perempuan',
                            ])
                            ->required(),
                        TextInput::make('nama_rombongan_belajar')
                            ->label('Kelas (Rombel)')
                            ->required(),
                    ])->columns(2),

                Section::make('Relasi Data')
                    ->schema([
                        Select::make('id_organization')
                            ->label('Unit')
                            ->options(Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id'))
                            ->searchable()
                            ->required(),
                        Select::make('id_kelas')
                            ->label('Tingkat')
                            ->options(Kelas::pluck('nama_kelas', 'id'))
                            ->searchable()
                            ->required(),
                        Select::make('id_employee')
                            ->label('Wali Kelas')
                            ->options(Employee::pluck('nama', 'id'))
                            ->searchable(),
                        Select::make('id_tahun_pelajaran')
                            ->label('Tahun Pelajaran')
                            ->options(TahunPelajaran::orderBy('id', 'desc')->pluck('tahun_pelajaran', 'id'))
                            ->default(fn() => TahunPelajaran::currentId())
                            ->searchable()
                            ->required(),
                    ])->columns(2),
            ]);
    }
}
