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
                Section::make('Event')->schema([

                    TextInput::make('nama')
                        ->label('Event Name')
                        ->placeholder('Example: Ceremony')
                        ->required(),
                    Select::make('kategori')
                        ->label('Category')
                        ->options(function (string $operation) {
                            return PenjadwalanKategori::query()

                                ->pluck('name', 'id');
                        })
                        ->required(),
                    Select::make('aktivitasOrganisasi')
                        ->relationship('organisasi', 'nama_organization')
                        ->label('Division Involved')
                        ->placeholder('Choose Division')
                        ->searchable()
                        ->preload()
                        ->multiple()

                        ->required(),
                ])->columnSpanFull(),
                Section::make('Waktu')->schema([
                    Group::make()->schema([

                        DatePicker::make('tanggal_mulai')
                            ->label('Start Date')
                            ->required()

                            ->live(),

                        DatePicker::make('tanggal_selesai')
                            ->label('Finish Date')
                            ->required()

                            ->afterOrEqual('tanggal_mulai')
                            ->live(),

                        TimePicker::make('jam_mulai')
                            ->label('Start Time')

                            ->seconds(false)
                            ->live(),

                        TimePicker::make('jam_selesai')
                            ->label('Finish Time')

                            ->seconds(false),
                    ])->columns(2),
                ])->columnSpanFull(),
            ]);
    }
}
