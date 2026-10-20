<?php

namespace App\Filament\Resources\KalenderAkademiks\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class KalenderAkademikForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Sekolah')->schema([
                    Hidden::make('id_organization')->default(fn () => auth()->user()->organizationId()),
                    Select::make('id_tahun_pelajaran')
                        ->relationship('tahunPelajaran', 'tahun_pelajaran')
                        ->required()
                        ->label('Tahun Pelajaran'),
                    TextInput::make('nama_sekolah')
                        ->label('Nama Sekolah'),
                    TextInput::make('yayasan')
                        ->label('Yayasan'),
                ])->columns(2),

                Section::make('Kategori Tampil')->schema([
                    CheckboxList::make('kategori_aktif')
                        ->options(\App\Models\KategoriProgramKerja::pluck('kategori_program_kerja', 'id'))
                        ->columns(3)
                        ->label('Kategori Event'),
                ]),

                Section::make('Daftar Event Kalender')->schema([
                    Select::make('programKerja')
                        ->relationship('programKerja', 'nama_program_kerja', fn (Builder $query) => $query->whereIn('id_organization', auth()->user()->organizationIds()))
                        ->multiple()
                        ->preload()
                        ->label('Pilih Project yang akan ditampilkan'),
                ]),

                Section::make('Potensi Jadwal Beririsan')->schema([
                    Toggle::make('show_conflicts')
                        ->default(true)
                        ->label('Tampilkan potensi jadwal beririsan'),
                ]),
            ]);
    }
}
