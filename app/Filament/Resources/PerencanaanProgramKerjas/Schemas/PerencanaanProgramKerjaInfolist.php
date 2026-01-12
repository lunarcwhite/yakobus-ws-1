<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Schemas;

use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PerencanaanProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Project')
                    ->schema([
                        TextEntry::make('nama_program_kerja')->hiddenLabel(),
                    ])->columnSpanFull(),
                Section::make('Informasi Project')
                    ->collapsed()
                    ->schema([
                        Group::make()->schema([
                            TextEntry::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran'),
                            TextEntry::make('bidang.nama_bidang')->label('Bidang'),
                            TextEntry::make('organization.nama_organization')->label('Unit'),
                        ])->columns(3),
                        Group::make()->schema([
                            TextEntry::make('tujuanStrategis.tujuan_strategis')
                                ->label('Tujuan strategis')
                                ->columns(2),
                            TextEntry::make('kriteria_sasaran_peserta')->label('Kriteria Sasaran Peserta'),
                        ])->columns(3),
                        Group::make()->schema([
                            TextEntry::make('latar_belakang_kebutuhan_isu')
                                ->label('Latar Belakang Kebutuhan / Isu'),
                            TextEntry::make('tanggal_mulai_rentang_program')
                                ->label('Tanggal Mulai Rentang Program')
                                ->date(),
                            TextEntry::make('tanggal_selesai_rentang_program')
                                ->label('Tanggal Selesai Rentang Program')
                                ->date(),
                        ])->columns(3),
                        Group::make()->schema([
                            TextEntry::make('latar_belakang_konteks')
                                ->label('Latar Belakang Konteks'),
                        ])->columns(3),
                        Section::make('Outcome')
                            ->collapsible()
                            ->schema([
                                RepeatableEntry::make('outcomes')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('outcome')->label('Outcome')
                                            // TextEntry::make('keterangan')
                                            //     ->label('Keterangan')

                                            ->columnSpanFull(),

                                        RepeatableEntry::make('indikatorOutcome')
                                            ->label('Indikator outcome')
                                            ->table([
                                                TableColumn::make('Indikator outcome'),
                                            ])
                                            ->schema([
                                                // TextEntry::make('target')->label('Target'),
                                                TextEntry::make('indikator_outcome')->hiddenLabel(),
                                                // TextEntry::make('keterangan')->label('Keterangan'),
                                            ])
                                            // ->columns(2)
                                            ->columnSpanFull()
                                            ->placeholder('Project tidak memiliki indikator outcome'),
                                        // nested repeatable entry for outputs
                                        RepeatableEntry::make('outputOutcome')
                                            ->label('Output kunci')
                                            ->table([
                                                TableColumn::make('Output kunci'),
                                            ])
                                            ->schema([
                                                // TextEntry::make('target')->label('Target'),
                                                TextEntry::make('output_kunci')->hiddenLabel(),
                                                // TextEntry::make('keterangan')->label('Keterangan'),
                                            ])
                                            // ->columns(2)
                                            ->columnSpanFull()
                                            ->placeholder('Project tidak memiliki output kunci'),
                                    ])
                                    ->columns(2)
                                    ->label('')
                                    ->placeholder('Project tidak memiliki outcome'),
                            ])->columnSpanFull(),

                        Section::make('Tanggal Pelaksanaan')
                            ->collapsible()
                            ->schema([
                                Group::make()->schema([
                                    TextEntry::make('tanggal_mulai_rentang_program')
                                        ->label('Tanggal Mulai Rentang Project')
                                        ->date(),
                                    TextEntry::make('tanggal_selesai_rentang_program')
                                        ->label('Tanggal Selesai Rentang Project')
                                        ->date(),
                                ])->columns(2),

                                RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('nama_kegiatan')->label('Event'),
                                        Group::make()->schema([

                                            TextEntry::make('tanggal_mulai_kegiatan')->label('Tanggal Mulai Pelaksanaan Event')->date(),
                                            TextEntry::make('tanggal_selesai_kegiatan')->label('Tanggal Selesai Pelaksanaan Event')->date(),
                                        ])->columns(2),
                                    ])

                                    ->label('')
                                    ->placeholder('Belum ada data'),
                            ]),

                        Section::make('Sasaran Peserta')
                            ->collapsible()
                            ->schema([
                                RepeatableEntry::make('sasaranPeserta')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('jumlah_peserta')->label('Jumlah'),
                                        TextEntry::make('satuanPeserta.satuan_peserta')->label('Satuan Peserta'),
                                        TextEntry::make('jenjang.jenjang')->label('Jenjang'),
                                    ])
                                    ->columns(2)

                                    ->placeholder('Belum ada data'),
                            ]),

                        Section::make('Fase Project')
                            ->collapsible()
                            ->schema([
                                RepeatableEntry::make('faseProgramKerja')
                                    ->label('Project phase')
                                    ->schema([
                                        Group::make()->schema([
                                            TextEntry::make('faseAktifitas.fase')
                                                ->label('Phase'),
                                            // TextEntry::make('keterangan')
                                            //     ->label('Keterangan Fase'),
                                        ])->columns(1),

                                        RepeatableEntry::make('aktivitasKunci')
                                            ->columns(2)
                                            ->hiddenLabel()
                                            ->schema([
                                                TextEntry::make('aktivitas_kunci')
                                                    ->label('Activity'),
                                                TextEntry::make('output_kunci')
                                                    ->label('Output Activity'),
                                                // TextEntry::make('keterangan')
                                                //     ->label('Keterangan')
                                                //     ->default('-'),
                                            ])
                                            ->placeholder('Phase ini tidak memiliki activity'),
                                    ])
                                    ->columns(1)
                                    ->placeholder('Project tidak memiliki phase'),

                            ])->columnSpanFull(),

                        Section::make('Aktor')
                            ->collapsible()
                            ->schema([
                                RepeatableEntry::make('aktor')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Nama'),
                                        TableColumn::make('Raci')
                                            ->width(110),
                                        TableColumn::make('Peran'),
                                        TableColumn::make('Unit bagian'),
                                        TableColumn::make('Keterangan'),
                                    ])
                                    ->schema([
                                        TextEntry::make('employee.nama')->label('Pegawai'),
                                        TextEntry::make('darci.darci')->label('RACI'),
                                        TextEntry::make('peran.peran')->label('Peran'),
                                        TextEntry::make('unit_bagian_terkait')->label('Unit Bagian Terkait'),
                                        TextEntry::make('keterangan')->label('Keterangan')->placeholder('-'),
                                    ])
                                    ->columns(2)
                                    ->label('')
                                    ->placeholder('Belum ada data'),
                            ])->columnSpanFull(),

                    ])->columnSpanFull(),
            ]);
    }
}
