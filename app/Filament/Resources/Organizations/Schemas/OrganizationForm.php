<?php

namespace App\Filament\Resources\Organizations\Schemas;

use App\Models\Employee;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrganizationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Organisasi')
                    ->schema([
                        TextInput::make('nama_organization_full')
                            ->label('Full name'),
                        TextInput::make('nama_organization')
                            ->label('Nama singkatan')
                            ->required(),
                        TextInput::make('kategori')
                            ->default('Non Pendidikan'),
                        TextInput::make('anggaran_organization')
                            ->label('Budget')
                            ->numeric()
                            ->required(),
                        TextInput::make('jumlah_siswa')
                            ->numeric(),
                        TextInput::make('anggaran_per_siswa')
                            ->label('Budget per siswa')
                            ->numeric()
                    ])->columnSpanFull(),

                Section::make('Kepala Unit')
                    ->description('Pilih kepala unit untuk organisasi ini')
                    ->schema([
                        Select::make('kepala_unit_id')
                            ->label('Pilih Kepala Unit')
                            ->options(Employee::pluck('nama', 'id'))
                            ->searchable()
                            ->required(),
                    ]),
            ]);
    }
}
