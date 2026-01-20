<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use App\Models\StatusApproval;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $user = Auth::user();
        $level = $user->level;

        return $schema

            ->schema([
                Section::make('Catatan Pengajuan')
                    ->icon('heroicon-m-information-circle')
                    ->visible(fn($record) => $record->catatanProgramKerja->isNotEmpty())
                    ->extraAttributes([
                        'style' => 'background-color: #eff6ff; border: 1px solid #dbeafe; border-left: 6px solid #3b82f6;',
                    ])
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('catatanProgramKerja')
                            ->hiddenLabel()
                            ->contained(false)
                            ->schema([
                                Group::make([
                                    TextEntry::make('user.name')
                                        ->label('Dibuat oleh')
                                        ->prefix('👤 ')
                                        ->weight('bold')
                                        ->color('info'),

                                    TextEntry::make('created_at')
                                        ->label('Waktu')
                                        ->since()
                                        ->color('gray'),
                                ])->columns(2),

                                TextEntry::make('catatan')
                                    ->label('Catatan')
                                    ->columnSpanFull()
                                    ->markdown(),

                            ]),
                    ])->columnSpanFull(),
                self::layoutWithRevision('Informasi project', 'Informasi project', [
                    Group::make()->schema([
                        TextEntry::make('nama_program_kerja')->label('Nama project'),
                        TextEntry::make('pic_project')->label('PIC project')
                            ->state(fn($record) => $record->aktor->where('id_peran', 16)->first()->employee->nama ?? 'Belum ada PIC project'),
                        TextEntry::make('kriteria_sasaran_peserta')->label('Kriteria sasaran peserta'),
                    ])->columns(3),
                    Group::make()->schema([
                        // TextEntry::make('bidang.nama_bidang')->label('Sector'),
                        TextEntry::make('tahunPelajaran.tahun_pelajaran')->label('Tahun ajaran'),
                        TextEntry::make('organization.nama_organization')->label('Unit/division'),
                        TextEntry::make('programOrganization.nama_organization')->label('Unit/division yang terlibat'),
                    ])->columns(3),

                    Group::make()->schema([
                        // TextEntry::make('kode_program_kerja')->label('Project Code'),
                        TextEntry::make('latar_belakang_kebutuhan_isu')
                            ->label('Latar belakang kebutuhan / isu'),
                        TextEntry::make('latar_belakang_konteks')
                            ->label('Latar belakang konteks'),
                        TextEntry::make('status_kepemilikan')
                            ->label('Status kepemilikan project')
                            ->hidden(function () use ($user) {
                                if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                                    return true;
                                }
                            })
                            ->badge()
                            ->getStateUsing(function (ProgramKerja $record) use ($user) {
                                // Safe check for PLH who might not have organization

                                if (! $user->id_organization) {
                                    return 'Connected';
                                }

                                return $record->id_organization == $user->id_organization
                                    ? 'Project Internal'
                                    : 'Project Undangan';
                            })
                            ->color(fn(string $state): string => match ($state) {
                                'Project Internal' => 'success',
                                'Project Undangan' => 'warning',
                                default => 'gray',
                            })
                            ->icon(fn(string $state): string => match ($state) {
                                'Project Internal' => 'heroicon-m-home',
                                'Project Undangan' => 'heroicon-m-user-group',
                                default => 'heroicon-m-eye',
                            }),
                    ])->columns(3),
                    Group::make()->schema([

                        TextEntry::make('kelengkapan_data')
                            ->label('Status draft project')
                            ->badge()
                            ->getStateUsing(fn($record) => $record->isComplete() ? 'Lengkap' : 'Belum lengkap')
                            ->color(fn(string $state): string => $state === 'Lengkap' ? 'success' : 'warning')
                            ->icon(fn(string $state): string => $state === 'Lengkap' ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle')
                            ->tooltip(function ($record): ?string {
                                $missing = $record->getIncompleteFields();

                                if (empty($missing)) {
                                    return '✓ Data sudah lengkap';
                                }

                                // Header dengan pembatas visual
                                $header = '⚠ Data yang belum terisi (' . count($missing) . ' data)';
                                $divider = str_repeat('─', 30); // Garis horizontal sederhana

                                // Format setiap item dengan bullet point unicode
                                $list = collect($missing)
                                    ->map(fn($item) => '• ' . trim($item))
                                    ->implode("\n");

                                return "{$header}\n{$divider}\n{$list}";
                            }),

                        TextEntry::make('status_approval')
                            ->label('Status approval project')
                            ->formatStateUsing(fn($state) => match ($state) {
                                StatusApproval::PENDING => 'Pending',
                                StatusApproval::DIAPPROVE_KEPALA_UNIT => 'Approved oleh Kepala Unit',
                                StatusApproval::DIREJECT_KEPALA_UNIT => 'Perlu revisi dari Kepala Unit',
                                StatusApproval::DIAJUKAN => 'Diajukan',
                                StatusApproval::DIAJUKAN_KE_PLH => 'Diajukan ke Executive Director',
                                StatusApproval::DIREJECT_PLH => 'Ditolak oleh Executive Director',
                                StatusApproval::DIAPPROVE_PLH => 'Approved oleh Executive Director',
                                default => '-',
                            }),
                        TextEntry::make('anggaran_project')
                            ->prefix('Rp ')
                            ->label('Anggaran project')
                            ->money('IDR', locale: 'id')
                            ->default(0)
                            ->belowContent(function ($state, $record) {

                                if ((int) $state === 0) {
                                    return null;
                                }

                                $anggaran = AnggaranProgramKerja::where(
                                    'id_program_kerja',
                                    $record->id
                                )->first();

                                if (! $anggaran) {
                                    return null;
                                }

                                return new HtmlString(
                                    '<a href="' .
                                        AnggaranProgramKerjaResource::getUrl('view', [
                                            'record' => $anggaran->id,
                                        ]) .
                                        '" style="color:#d97706;font-weight:500;text-decoration:none"
               onmouseover="this.style.textDecoration=\'underline\'"
               onmouseout="this.style.textDecoration=\'none\'">
                Lihat rincian budget project
             </a>'
                                );
                            }),

                    ])->columns(3),
                    Group::make()->schema([
                        TextEntry::make('tujuanStrategis.tujuan_strategis')
                            ->label('Project Strategic Objectives'),
                    ])->columnSpanFull(),
                    // TextEntry::make('latar_belakang_konteks')
                    //     ->label('Latar belakang konteks')
                    //     ->columnSpanFull(),
                    TextEntry::make('proker_pembinaan')
                        ->hiddenLabel()
                        ->state(
                            fn($record) => 'Project ' . $record->nama_program_kerja . ' merupakan project pembinaan dan pengembangan Human Resource Unit/Division'
                        )
                        ->visible(
                            fn($record) => $record->prokerPengembanganPembinaanHR()->exists()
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

                // Section::make('Outcome')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                self::layoutWithRevision('Tanggal pelaksanaan event', 'Tanggal pelaksanaan event', [
                    Group::make()->schema([
                        TextEntry::make('tanggal_mulai_rentang_program')
                            ->label('Tanggal mulai project')
                            ->date(),
                        TextEntry::make('tanggal_selesai_rentang_program')
                            ->label('Tanggal selesai project')
                            ->date(),
                    ])->columns(2),

                    RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('nama_kegiatan')->label('Event'),
                            Group::make()->schema([

                                TextEntry::make('tanggal_mulai_kegiatan')->label('Tanggal mulai event')->date(),
                                TextEntry::make('tanggal_selesai_kegiatan')->label('Tanggal selesai event')->date(),
                            ])->columns(2),
                        ])

                        ->label('')
                        ->placeholder('Project tidak memiliki tanggal pelaksanaan event'),
                ]),
                // Section::make('Tanggal Pelaksanaan')
                //     ->collapsible()
                //     ->schema([

                //     ]),

                self::layoutWithRevision('Sasaran peserta', 'Sasaran peserta', [
                    RepeatableEntry::make('sasaranPeserta')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('jumlah_peserta')->label('Jumlah peserta'),
                            TextEntry::make('satuanPeserta.satuan_peserta')->label('Peserta'),
                            TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                        ])
                        ->columns(2)
                        ->placeholder('Project tidak memiliki peserta'),
                ]),

                // Section::make('Sasaran Peserta')
                //     ->collapsible()
                //     ->schema([

                //     ]),

                self::layoutWithRevision('Project phase', 'Phase project', [
                    RepeatableEntry::make('faseProgramKerja')
                        ->label('Project phase')
                        ->grid(2)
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

                // Section::make('Fase Program Kerja')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                self::layoutWithRevision('Aktor', 'Raci', [
                    RepeatableEntry::make('aktor')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('Nama'),
                            TableColumn::make('RACI')
                                ->width(110),
                            TableColumn::make('Peran'),
                            TableColumn::make('Unit/division terkait'),
                            TableColumn::make('Keterangan'),
                        ])
                        ->schema([
                            TextEntry::make('employee.nama')->label('Nama pegawai'),
                            TextEntry::make('darci.darci')->label('RACI'),
                            TextEntry::make('peran.peran')->label('Peran'),
                            TextEntry::make('unit_bagian_terkait')->label('Unit/division terkait'),
                            TextEntry::make('keterangan')->label('Keterangan')->placeholder('-'),
                        ])
                        ->columns(2)
                        ->label('')
                        ->placeholder('Project ini tidak memiliki aktor (RACI)'),
                ])->columnSpanFull(),
                Section::make('Budget Project')
                    ->icon('heroicon-m-banknotes')
                    ->visible(fn($record) => $record->anggaranProgramKerja->isNotEmpty())
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('kategoriItemAnggaran')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('nama_kategori')
                                    ->label('Budget kategori')
                                    ->weight('bold')
                                    ->color('primary'),
                                RepeatableEntry::make('items')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Budget item'),
                                        TableColumn::make('Rate'),
                                        TableColumn::make('Keterangan'),
                                        TableColumn::make('Qty'),
                                        TableColumn::make('Freq'),
                                        TableColumn::make('Vol'),
                                        TableColumn::make('Total'),
                                    ])
                                    ->schema([
                                        TextEntry::make('nama_item_anggaran')
                                            ->label('Item Anggaran')
                                            ->placeholder('-'),
                                        TextEntry::make('harga_satuan')
                                            ->label('Rate')
                                            // ->money('IDR', locale: 'id')
                                            ->placeholder('-'),
                                        TextEntry::make('keterangan')
                                            ->label('Keterangan')
                                            ->placeholder('-'),

                                        TextEntry::make('qty')->label('Q1')
                                            ->numeric()
                                            ->placeholder('-'),

                                        TextEntry::make('freq')->label('Q2')
                                            ->numeric()
                                            ->placeholder('-'),

                                        TextEntry::make('vol')->label('Q3')
                                            ->numeric()
                                            ->placeholder('-'),

                                        TextEntry::make('total_budget_line')
                                            ->label('Total')
                                            ->money('IDR', locale: 'id')
                                            ->placeholder('-')
                                    ]),
                            ])
                            ->columnSpanFull()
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
                        TextEntry::make('created_at')->label('Created At')->dateTime(),
                        TextEntry::make('updated_at')->label('Updated At')->dateTime(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }

    // Buat Repisi

    protected static function layoutWithRevision(string $title, string $revisionKey, array $schema): Group
    {
        return Group::make()->schema([
            // 1. REVISION ALERT (Full Width, appearing above the section)
            Section::make()
                ->visible(fn($record) => self::hasRevision($record, $revisionKey))
                ->extraAttributes([
                    'style' => 'background-color: #fef2f2; border: 1px solid #fee2e2; border-left: 6px solid #ef4444; margin-bottom: -1rem; position: relative; z-index: 10;',
                ])
                ->schema([
                    RepeatableEntry::make('revisi_notes_' . str($revisionKey)->slug())
                        ->state(fn($record) => $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', $revisionKey))
                        ->hiddenLabel()
                        ->schema([
                            Grid::make(2)->schema([
                                TextEntry::make('keterangan_revisi')
                                    ->label(fn($record) => '⚠️ Catatan dari ' . strtoupper($record->user->name ?? 'Unit/division head'))
                                    ->color('danger')
                                    ->weight('bold')
                                    ->columnSpan(1),

                                // A "See History" Action button inside the alert
                                Action::make('viewHistory')
                                    ->label('Lihat riwayat perubahan ' . $title)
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
                ->extraAttributes(fn($record) => [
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
            ->map(fn($v, $k) => str($k)->replace('_', ' ')->title() . ': ' . (is_array($v) ? json_encode($v) : $v))
            ->implode("\n");
    }
}
