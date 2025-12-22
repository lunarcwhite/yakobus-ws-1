<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema

            ->schema([

                self::layoutWithRevision('Informasi Program Kerja', 'Informasi program kerja', [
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
                            fn ($record) => 'Program kerja termasuk program pengembangan dan pembinaan HR'
                        )
                        ->visible(
                            fn ($record) => $record->prokerPengembanganPembinaanHR()->exists()
                        )
                        ->color('success')
                        ->icon('heroicon-o-check-circle'),
                ])->columnSpanFull(),

                // Section::make('Informasi Program Kerja')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                self::layoutWithRevision('Outcome', 'Outcome', [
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

                // Section::make('Outcome')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                self::layoutWithRevision('Tanggal Pelaksanaan', 'Tanggal pelaksanaan', [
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
                // Section::make('Tanggal Pelaksanaan')
                //     ->collapsible()
                //     ->schema([

                //     ]),

                self::layoutWithRevision('Sasaran Peserta', 'Sasaran peserta', [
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

                // Section::make('Sasaran Peserta')
                //     ->collapsible()
                //     ->schema([

                //     ]),

                self::layoutWithRevision('Fase Program Kerja', 'Fase program kerja', [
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
                                        ->label('Aktivitas'),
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

                // Section::make('Fase Program Kerja')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                self::layoutWithRevision('Aktor', 'Raci', [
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
                // Section::make('Aktor')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                // Section::make('Revisi')
                //     ->collapsible()
                //     ->schema([
                //         RepeatableEntry::make('revisiProgramKerja')
                //             ->grid(2)
                //             ->hiddenLabel()
                //             ->schema([
                //                 Group::make()->schema([

                //                     TextEntry::make('bagian_yang_perlu_direvisi')->label('Bagian Yang Perlu Direvisi'),
                //                     TextEntry::make('user.name')
                //                         ->label('Revisian dari')
                //                         ->placeholder('-'),
                //                 ])->columns(2),
                //                 TextEntry::make('keterangan_revisi')->label('Keterangan')->placeholder('-'),
                //             ])
                //             ->placeholder('Belum ada data'),
                //     ])->columnSpanFull(),

                Section::make('Status & Waktu')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('created_at')->label('Dibuat Pada')->dateTime(),
                        TextEntry::make('updated_at')->label('Diperbarui Pada')->dateTime(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }

    // Buat Repisi

    protected static function layoutWithRevision(string $title, string $revisionKey, array $schema): Group
    {
        return Group::make()->schema([
            // 1. REVISION ALERT (Full Width, appearing above the section)
            Section::make()
                ->hidden(fn ($record) => $record->status_approval != 2)
                ->visible(fn ($record) => self::hasRevision($record, $revisionKey))
                ->extraAttributes([
                    'style' => 'background-color: #fef2f2; border: 1px solid #fee2e2; border-left: 6px solid #ef4444; margin-bottom: -1rem; position: relative; z-index: 10;',
                ])
                ->schema([
                    RepeatableEntry::make('revisi_notes_'.str($revisionKey)->slug())
                        ->state(fn ($record) => $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', $revisionKey))
                        ->hiddenLabel()
                        ->schema([
                            Grid::make(2)->schema([
                                TextEntry::make('keterangan_revisi')
                                    ->label(fn ($record) => '⚠️ CATATAN REVISI DARI '.strtoupper($record->user->name ?? 'KEPALA UNIT'))
                                    ->color('danger')
                                    ->weight('bold')
                                    ->columnSpan(1),

                                // A "See History" Action button inside the alert
                                Action::make('viewHistory')
                                    ->label('Lihat History '.$title)
                                    ->icon('heroicon-m-clock')
                                    ->color('danger')
                                    ->size('sm')
                                    ->modalSubmitAction(false)
                                    ->modalContent(function ($record) use ($revisionKey) {
                                        $programKerja = $record->programKerja ?? ProgramKerja::find($record->id_program_kerja);

                                        // FILTER LOGS HERE
                                        $activities = $programKerja->activities()
                                            ->where('event', ['updated', 'deleted'])
                                            ->latest()
                                            ->get()
                                            ->filter(function ($activity) use ($revisionKey) {

                                                // if ($revisionKey == 'Informasi program kerja' && $activity->subject_type == ProgramKerja::class) {
                                                //     // Check if any of the changed keys belong to the main table
                                                //     return true;
                                                // }

                                                // 2. Check the 'section' property we added in tapActivity
                                                return ($activity->properties['section'] ?? null) == $revisionKey;
                                            });

                                        return view('filament.components.history-table', [
                                            'activities' => $activities,
                                        ]);
                                    }),

                            ]),
                        ]),
                ]),

            // 2. MAIN CONTENT SECTION (Full Width)
            Section::make($title)
                ->collapsible()
                ->schema($schema)
                ->extraAttributes(fn ($record) => [
                    'style' => self::hasRevision($record, $revisionKey)
                        ? 'border-top: none; border-top-left-radius: 0; border-top-right-radius: 0;' : '',
                ]),
        ]);
    }

    protected static function hasRevision($record, $sectionName): bool
    {
        return $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', $sectionName)->isNotEmpty();
    }

    protected static function formatLog($state): ?string
    {
        if (! $state) {
            return null;
        }

        return collect($state)
            ->forget(['updated_at', 'id', 'id_program_kerja']) // Hide technical fields
            ->map(fn ($v, $k) => str($k)->replace('_', ' ')->title().': '.(is_array($v) ? json_encode($v) : $v))
            ->implode("\n");
    }
}
