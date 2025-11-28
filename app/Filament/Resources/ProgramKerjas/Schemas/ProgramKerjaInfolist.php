<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema

            ->schema([

                Section::make('Informasi Program Kerja')->schema([
                    Group::make()->schema([
                        TextEntry::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran'),
                        TextEntry::make('bidang.nama_bidang')->label('Bidang'),
                        TextEntry::make('organization.nama_organization')->label('Unit'),
                    ])->columns(3),

                    Group::make()->schema([
                        TextEntry::make('kode_program_kerja')->label('Kode Program Kerja'),
                        TextEntry::make('nama_program_kerja')->label('Nama Program Kerja'),
                        TextEntry::make('kriteria_sasaran_peserta')->label('Kriteria Sasaran Peserta'),
                    ])->columns(3),
                    Group::make()->schema([

                        TextEntry::make('latar_belakang_kebutuhan_isu')
                            ->label('Latar Belakang Kebutuhan / Isu'),
                        TextEntry::make('status_approval')
                            ->label('Status Program')
                            ->formatStateUsing(fn ($state) => match ($state) {
                                0 => 'Pending',
                                1 => 'Approved',
                                2 => 'Butuh Revisi',
                                3 => 'Diajukan',
                                default => '-',
                            }),
                        TextEntry::make('status_changed_by')
                            ->label('Diubah Oleh'),
                    ])->columns(3),
                    TextEntry::make('latar_belakang_konteks')
                        ->label('Latar Belakang Konteks')
                        ->columnSpanFull(),
                ])->columnSpanFull(),

                Section::make('Outcome')
                    ->schema([
                        RepeatableEntry::make('outcomes')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('outcome')->label('Outcome'),
                                TextEntry::make('keterangan')
                                    ->label('Keterangan')

                                    ->columnSpanFull(),

                                // nested repeatable entry for outputs
                                RepeatableEntry::make('outputOutcome')
                                    ->label('Output Kunci')
                                    ->schema([
                                        TextEntry::make('output_outcome')->label('Output Kunci'),
                                        TextEntry::make('target')->label('Target'),
                                        TextEntry::make('keterangan')->label('Keterangan'),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull()
                                    ->placeholder('Belum ada output kunci'),
                            ])
                            ->columns(2)
                            ->label('')
                            ->placeholder('Belum ada outcome'),
                    ]),

                Section::make('Tanggal Pelaksanaan')->schema([
                    Group::make()->schema([
                        TextEntry::make('tanggal_mulai_rentang_program')
                            ->label('Tanggal Mulai Rentang Program')
                            ->date(),
                        TextEntry::make('tanggal_selesai_rentang_program')
                            ->label('Tanggal Selesai Rentang Program')
                            ->date(),
                    ])->columns(2),

                    RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('nama_kegiatan')->label('Kegiatan'),
                            Group::make()->schema([

                                TextEntry::make('tanggal_mulai_kegiatan')->label('Tanggal Mulai Pelaksanaan Kegiatan')->date(),
                                TextEntry::make('tanggal_selesai_kegiatan')->label('Tanggal Selesai Pelaksanaan Kegiatan')->date(),
                            ])->columns(2),
                        ])

                        ->label('')
                        ->placeholder('Belum ada data'),
                ]),

                Section::make('Sasaran Peserta')->schema([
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

                Section::make('Fase Program Kerja')
                    ->schema([
                        RepeatableEntry::make('faseProgramKerja')
                            ->label('Fase Program Kerja')
                            ->hiddenLabel()
                            ->schema([
                                Group::make()->schema([

                                    TextEntry::make('faseAktifitas.fase')
                                        ->label('Fase'),

                                    TextEntry::make('keterangan')
                                        ->label('Keterangan Fase'),
                                ])->columns(1),

                                RepeatableEntry::make('aktifitasKunci')
                                    ->columns(2)
                                    ->label('Aktivitas Kunci')
                                    ->schema([
                                        TextEntry::make('aktivitas_kunci')
                                            ->label('Aktivitas'),
                                        TextEntry::make('output_kunci')
                                            ->label('Output Aktivitas'),
                                        TextEntry::make('target')
                                            ->label('Target'),
                                        TextEntry::make('keterangan')
                                            ->label('Keterangan Aktivitas')
                                            ->default('-'),
                                    ]),
                            ])
                            ->columns(1)
                            ->placeholder('Belum ada data'),

                    ]),

                Section::make('Aktor')->schema([
                    RepeatableEntry::make('aktor')
                        ->hiddenLabel()
                        ->schema([

                            TextEntry::make('employee.nama')->label('Pegawai'),
                            TextEntry::make('darci.darci')->label('RACI'),
                            TextEntry::make('unit_bagian_terkait')->label('Unit Bagian Terkait'),
                            TextEntry::make('peran.peran')->label('Peran'),
                            TextEntry::make('keterangan')->label('Keterangan')->placeholder('-'),
                        ])
                        ->columns(2)
                        ->label('')
                        ->placeholder('Belum ada data'),
                ])->columnSpanFull(),

                Section::make('Revisi')->schema([
                    RepeatableEntry::make('revisiProgramKerja')
                        ->grid(2)
                        ->hiddenLabel()
                        ->schema([
                            Group::make()->schema([

                                TextEntry::make('bagian_yang_perlu_direvisi')->label('Bagian Yang Perlu Direvisi'),
                                TextEntry::make('user.name')
                                    ->label('Revisian dari')
                                    ->placeholder('-'),
                            ])->columns(2),
                            TextEntry::make('keterangan_revisi')->label('Keterangan')->placeholder('-'),
                        ])
                        ->placeholder('Belum ada data'),
                ])->columnSpanFull(),

                Section::make('Status & Waktu')->schema([

                    TextEntry::make('created_at')->label('Dibuat Pada')->dateTime(),
                    TextEntry::make('updated_at')->label('Diperbarui Pada')->dateTime(),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
