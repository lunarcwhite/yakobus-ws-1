<?php

namespace App\Filament\Resources\Ekstrakurikulers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EkstrakurikulerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Ekstrakurikuler')
                    ->schema([
                        Group::make()->schema([
                            TextInput::make('nama_ekskul')
                                ->label('Nama Ekskul')
                                ->maxLength(255),
                            TextInput::make('kategori')
                                ->label('Kategori')
                                ->maxLength(255),
                        ])->columns(2),

                        Group::make()->schema([
                            TextInput::make('tempat_pelaksanaan')
                                ->label('Tempat Pelaksanaan')
                                ->maxLength(255),
                            TextInput::make('fee_pertemuan')
                                ->label('Fee Per Pertemuan')
                                ->moneyInput(),
                        ])->columns(2),

                        TextInput::make('fee_alternate')->label('Fee Alternate')->required()->default(0)->numeric()->minValue(0)->moneyInput(),

                        Group::make()->schema([
                            TextInput::make('kuota')
                                ->label('Kuota')
                                ->numeric()
                                ->minValue(0),
                            TextInput::make('minimal_kuota')
                                ->label('Minimal Kuota')
                                ->numeric()
                                ->minValue(0),
                        ])->columns(2),

                        Textarea::make('deskripsi')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Status & Pilihan')
                    ->schema([
                        Group::make()->schema([
                            Toggle::make('is_wajib')
                                ->label('Wajib'),
                            Toggle::make('is_pilihan_1')
                                ->label('Pilihan 1'),
                            Toggle::make('is_pilihan_2')
                                ->label('Pilihan 2'),
                            Toggle::make('is_active')
                                ->label('Aktif')
                                ->default(true),
                        ])->columns(4),
                    ])
                    ->columnSpanFull(),

                Section::make('Relasi Project')
                    ->schema([
                        Select::make('id_program_kerja')
                            ->label('Project')
                            ->relationship(
                                name: 'programKerja',
                                titleAttribute: 'nama_program_kerja',
                                modifyQueryUsing: fn($query) => $query->whereHas('prokerIsEkskur')->with('organization'),
                            )
                            ->getOptionLabelFromRecordUsing(
                                fn($record) => "{$record->nama_program_kerja} ({$record->organization?->nama_organization})"
                            )
                            ->searchable(['nama_program_kerja'])
                            ->preload()
                            ->nullable(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
