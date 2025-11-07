<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Program Kerja')->schema([
                    Group::make()->schema([

                        Select::make('id_tahun_pelajaran')
                            ->label('Tahun Pelajaran')
                            ->searchable()
                            ->preload()
                            ->relationship('tahunPelajaran', 'tahun_pelajaran')
                            ->required(),

                        Select::make('id_bidang')
                            ->label('Bidang')
                            ->searchable()
                            ->preload()
                            ->relationship('bidang', 'nama_bidang')
                            ->required(),
                        Select::make('id_organization')
                            ->label('Unit')
                            ->searchable()
                            ->preload()
                            ->relationship('organization', 'nama_organization')
                            ->required(),
                    ])->columns(3),
                    // TextInput::make('kode_program_kerja')
                    //     ->required(),
                    Group::make()->schema([

                        Group::make()->schema([

                            TextInput::make('kode_program_kerja')
                                ->label('Kode Program Kerja')
                                ->required(),

                            TextInput::make('nama_program_kerja')
                                ->label('Nama Program Kerja')
                                ->required(),

                            DatePicker::make('tanggal_mulai_rentang_program')
                                ->label('Tanggal Mulai Rentang Program')
                                ->required(),
                            DatePicker::make('tanggal_selesai_rentang_program')
                                ->label('Tanggal Selesai Rentang Program')
                                ->required(),
                        ]),
                        Group::make()->schema([
                            Textarea::make('latar_belakang_kebutuhan_isu')
                                ->rows(5)
                                ->label('Latar Belakang Kebutuhan Isu')
                                ->required(),

                            Textarea::make('latar_belakang_konteks')
                                ->label('Latar Belakang Konteks')
                                ->rows(5)
                                ->required(),

                        ]),
                    ])->columns(2),
                    TextInput::make('kriteria_sasaran_peserta')
                        ->label('Kriteria Sasaran Peserta')
                        ->required(),
                    Repeater::make('sasaran_Peserta')

                        ->createItemButtonLabel('Tambah Sasaran Peserta')
                        ->label('Sasaran Peserta')
                        ->relationship('sasaranPeserta')
                        ->schema([
                            TextInput::make('jumlah_peserta')
                                ->label('Jumlah')
                                ->numeric()
                                ->required(),
                            TextInput::make('satuan_peserta')->required()->label('Satuan'),
                            // ...
                        ]),
                    Repeater::make('tanggal_pelaksanaan_kegiatan')

                        ->createItemButtonLabel('Tambah Tanggal')
                        ->label('Tanggal Pelaksanaan Kegiatan')
                        ->relationship('tanggalPelaksanaanKegiatan')
                        ->schema([
                            DatePicker::make('tanggal_mulai_kegiatan')
                                ->label('Tanggal Mulai')
                                ->required(),
                            DatePicker::make('tanggal_selesai_kegiatan')
                                ->label('Tanggal Selesai')
                                ->required(),
                        ]),

                    Select::make('status_approval')
                        ->label('Status Approval')
                        ->options([
                            0 => 'Under Review',
                            1 => 'Approved',
                            2 => 'Butuh Revisi',
                        ])
                        ->required()
                        ->default(0),
                ])->columnSpanFull(),
            ]);
    }
}
