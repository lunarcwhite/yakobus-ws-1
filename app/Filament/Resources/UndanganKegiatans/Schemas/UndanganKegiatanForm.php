<?php

namespace App\Filament\Resources\UndanganKegiatans\Schemas;

use App\Models\PenjadwalanKategori;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UndanganKegiatanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kegiatan')->schema([

                    TextInput::make('nama')
                        ->label('Nama Kegiatan')
                        ->placeholder('Contoh: Upacara Bendera')
                        ->required(),
                    Select::make('kategori')
                        ->searchable()
                        ->preload()
                        ->options(function (string $operation) {
                            return PenjadwalanKategori::query()

                                ->pluck('name', 'id');
                        })
                        ->required(),
                    Select::make('aktivitasOrganisasi')
                        ->relationship('organisasi', 'nama_organization')
                        ->label('Unit yang Terlibat')
                        ->placeholder('Pilih unit')
                        ->searchable()
                        ->preload()
                        ->multiple()

                        ->required(),
                ])->columnSpanFull(),
                Section::make('Waktu')->schema([
                    Group::make()->schema([

                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->required()

                            ->live(),

                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->required()

                            ->afterOrEqual('tanggal_mulai')
                            ->live(),

                        TimePicker::make('jam_mulai')
                            ->label('Jam Mulai')

                            ->seconds(false)
                            ->live(),

                        TimePicker::make('jam_selesai')
                            ->label('Jam Selesai')

                            ->seconds(false),
                    ])->columns(2),
                ])->columnSpanFull(),
            ]);
    }
}
