<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use Filament\Forms\Components\Repeater\TableColumn;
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

                Section::make('Informasi Program Kerja')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran'),
                        Group::make()->schema([
                            TextEntry::make('bidang.nama_bidang')->label('Bidang'),
                            TextEntry::make('organization.nama_organization')->label('Unit Yang Membuat'),
                            TextEntry::make('programOrganization.nama_organization')->label('Unit Yang Terlibat'),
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
                                ->formatStateUsing(fn($state) => match ($state) {
                                    0 => 'Pending',
                                    1 => 'Approved',
                                    2 => 'Butuh Revisi',
                                    3 => 'Diajukan',
                                    default => '-',
                                }),
                            TextEntry::make('status_changed_by')
                                ->label('Diubah Oleh'),
                        ])->columns(3),
                        Group::make()->schema([
                            TextEntry::make('latar_belakang_konteks')
                                ->label('Latar Belakang Konteks'),
                            TextEntry::make('tujuanStrategis.tujuan_strategis')
                                ->label('Tujuan strategis'),
                        ])->columns(3),
                        TextEntry::make('latar_belakang_konteks')
                            ->label('Latar Belakang Konteks')
                            ->columnSpanFull(),
                        TextEntry::make('proker_pembinaan')
                            ->hiddenLabel()
                            ->state(
                                fn($record) =>
                                "Program kerja termasuk program pengembangan dan pembinaan HR"
                            )
                            ->visible(
                                fn($record) =>
                                $record->prokerPengembanganPembinaanHR()->exists()
                            )
                            ->color('success')
                            ->icon('heroicon-o-check-circle'),
                    ])->columnSpanFull(),

                Section::make('Outcome')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('outcomes')
                            ->grid(2)
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('outcome')->label('Outcome')
                                    // TextEntry::make('keterangan')
                                    //     ->label('Keterangan')

                                    ->columnSpanFull(),

                                RepeatableEntry::make('indikatorOutcome')
                                    // ->label('Indikator outcome')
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
                                    ->placeholder('Belum ada indikator outcome'),
                                // nested repeatable entry for outputs
                                RepeatableEntry::make('outputOutcome')
                                    ->label('Output Kunci')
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
                                    ->placeholder('Belum ada output kunci'),
                            ])
                            ->columns(2)
                            ->label('')
                            ->placeholder('Belum ada outcome'),
                    ])->columnSpanFull(),

                Section::make('Tanggal Pelaksanaan')
                    ->collapsible()
                    ->schema([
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

                Section::make('Fase Program Kerja')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('faseProgramKerja')
                            ->label('Fase Program Kerja')
                            ->grid(2)
                            ->schema([
                                Group::make()->schema([
                                    TextEntry::make('faseAktifitas.fase')
                                        ->label('Fase'),
                                    // TextEntry::make('keterangan')
                                    //     ->label('Keterangan Fase'),
                                ])->columns(1),

                                RepeatableEntry::make('aktivitasKunci')
                                    ->columns(2)
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('aktivitas_kunci')
                                            ->label('Aktivitas kunci'),
                                        TextEntry::make('output_kunci')
                                            ->label('Output Aktivitas'),
                                        // TextEntry::make('keterangan')
                                        //     ->label('Keterangan')
                                        //     ->default('-'),
                                    ]),
                            ])
                            ->columns(1)
                            ->placeholder('Belum ada data'),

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

                Section::make('Revisi')
                    ->collapsible()
                    ->schema([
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

                Section::make('Status & Waktu')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('created_at')->label('Dibuat Pada')->dateTime(),
                        TextEntry::make('updated_at')->label('Diperbarui Pada')->dateTime(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }
}
