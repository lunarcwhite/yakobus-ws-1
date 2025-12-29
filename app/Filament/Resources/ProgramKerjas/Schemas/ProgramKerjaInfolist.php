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

                self::layoutWithRevision('Project Information', 'Project Information', [
                    TextEntry::make('tahunPelajaran.tahun_pelajaran')->label('School Year'),
                    Group::make()->schema([
                        TextEntry::make('bidang.nama_bidang')->label('Sector'),
                        TextEntry::make('organization.nama_organization')->label('Division'),
                        TextEntry::make('programOrganization.nama_organization')->label('Division Involved'),
                    ])->columns(3),

                    Group::make()->schema([
                        TextEntry::make('kode_program_kerja')->label('Project Code'),
                        TextEntry::make('nama_program_kerja')->label('Project Name'),
                        TextEntry::make('kriteria_sasaran_peserta')->label('Participant Target Criteria'),
                    ])->columns(3),
                    Group::make()->schema([

                        TextEntry::make('latar_belakang_kebutuhan_isu')
                            ->label('Background of the Issue'),
                        TextEntry::make('status_approval')
                            ->label('Approval Status')
                            ->formatStateUsing(fn($state) => match ($state) {
                                0 => 'Pending',
                                1 => 'Approved',
                                2 => 'Butuh Revisi',
                                3 => 'Diajukan',
                                default => '-',
                            }),
                        TextEntry::make('status_changed_by')
                            ->label('Changed By'),
                    ])->columns(3),
                    Group::make()->schema([
                        TextEntry::make('latar_belakang_konteks')
                            ->label('Context Background'),
                        TextEntry::make('tujuanStrategis.tujuan_strategis')
                            ->label('Project Strategic Objectives'),
                        TextEntry::make('kelengkapan_data')
                            ->label('Draft Status')
                            ->getStateUsing(
                                fn($record) =>
                                $record->isComplete() ? 'Complete' : 'Incomplete'
                            )
                            ->badge()
                            ->color(fn(string $state): string => match ($state) {
                                'Complete' => 'success',
                                'Incomplete' => 'warning',
                                default => 'gray',
                            })
                            ->icon(fn(string $state): string => match ($state) {
                                'Complete' => 'heroicon-m-check-badge',
                                'Incomplete' => 'heroicon-m-exclamation-triangle',
                                default => 'heroicon-m-question-mark-circle',
                            })
                            // Menampilkan daftar kekurangan saat kursor diarahkan ke badge
                            ->tooltip(function ($record): ?string {
                                $missing = $record->getIncompleteFields();

                                if (empty($missing)) {
                                    return "✓ All data is complete";
                                }

                                // Header dengan pembatas visual
                                $header = "⚠ INCOMPLETE DATA (" . count($missing) . " items)";
                                $divider = str_repeat("─", 30); // Garis horizontal sederhana

                                // Format setiap item dengan bullet point unicode
                                $list = collect($missing)
                                    ->map(fn($item) => "• " . trim($item))
                                    ->implode("\n");

                                return "{$header}\n{$divider}\n{$list}";
                            })
                    ])->columns(3),
                    TextEntry::make('latar_belakang_konteks')
                        ->label('Context Background')
                        ->columnSpanFull(),
                    TextEntry::make('proker_pembinaan')
                        ->hiddenLabel()
                        ->state(
                            fn($record) => 'Project including in HR Development and Coaching Project'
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

                self::layoutWithRevision('Outcomes', 'Outcomes', [
                    RepeatableEntry::make('outcomes')
                        ->grid(2)
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('outcome')->label('Outcome')
                                // TextEntry::make('keterangan')
                                //     ->label('Keterangan')

                                ->columnSpanFull(),

                            RepeatableEntry::make('indikatorOutcome')
                                ->label('Outcome Indicator')
                                ->table([
                                    TableColumn::make('Outcome indicator'),
                                ])
                                ->schema([
                                    // TextEntry::make('target')->label('Target'),
                                    TextEntry::make('indikator_outcome')->hiddenLabel(),
                                    // TextEntry::make('keterangan')->label('Keterangan'),
                                ])
                                // ->columns(2)
                                ->columnSpanFull()
                                ->placeholder("Doesn't have any outcome indicator"),
                            // nested repeatable entry for outputs
                            RepeatableEntry::make('outputOutcome')
                                ->label('Key output')
                                ->table([
                                    TableColumn::make('Key Output'),
                                ])
                                ->schema([
                                    // TextEntry::make('target')->label('Target'),
                                    TextEntry::make('output_kunci')->hiddenLabel(),
                                    // TextEntry::make('keterangan')->label('Keterangan'),
                                ])
                                // ->columns(2)
                                ->columnSpanFull()
                                ->placeholder("Doesn't have any key output"),
                        ])
                        ->columns(2)
                        ->label('')
                        ->placeholder("Project doesn't have any outcome"),
                ])->columnSpanFull(),

                // Section::make('Outcome')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                self::layoutWithRevision('Implementation Date', 'Implementation Date', [
                    Group::make()->schema([
                        TextEntry::make('tanggal_mulai_rentang_program')
                            ->label('Project Start Date')
                            ->date(),
                        TextEntry::make('tanggal_selesai_rentang_program')
                            ->label('Project Finish Date')
                            ->date(),
                    ])->columns(2),

                    RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('nama_kegiatan')->label('Event'),
                            Group::make()->schema([

                                TextEntry::make('tanggal_mulai_kegiatan')->label('Event Start Date')->date(),
                                TextEntry::make('tanggal_selesai_kegiatan')->label('Event Finish Date')->date(),
                            ])->columns(2),
                        ])

                        ->label('')
                        ->placeholder('Doesn\'t have any event date'),
                ]),
                // Section::make('Tanggal Pelaksanaan')
                //     ->collapsible()
                //     ->schema([

                //     ]),

                self::layoutWithRevision('Target Participant', 'Target Participant', [
                    RepeatableEntry::make('sasaranPeserta')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('jumlah_peserta')->label('Quantity'),
                            TextEntry::make('satuanPeserta.satuan_peserta')->label('Participant'),
                            TextEntry::make('jenjang.jenjang')->label('Participant Level'),
                        ])
                        ->columns(2)
                        ->placeholder('Doesn\'t have any participant'),
                ]),

                // Section::make('Sasaran Peserta')
                //     ->collapsible()
                //     ->schema([

                //     ]),

                self::layoutWithRevision('Project Phase', 'Project Phase', [
                    RepeatableEntry::make('faseProgramKerja')
                        ->label('Project Phase')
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
                                        ->label('Activity Output'),
                                    // TextEntry::make('keterangan')
                                    //     ->label('Keterangan')
                                    //     ->default('-'),
                                ])
                                ->placeholder('Doesn\'t have any Activity'),
                        ])
                        ->columns(1)
                        ->placeholder('Doesn\'t have any phase'),
                ])->columnSpanFull(),

                // Section::make('Fase Program Kerja')
                //     ->collapsible()
                //     ->schema([

                //     ])->columnSpanFull(),

                self::layoutWithRevision('Actor', 'Raci', [
                    RepeatableEntry::make('aktor')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('Name'),
                            TableColumn::make('RACI')
                                ->width(110),
                            TableColumn::make('Responsibility'),
                            TableColumn::make('Division Involved'),
                            TableColumn::make('Note'),
                        ])
                        ->schema([
                            TextEntry::make('employee.nama')->label('Employee Name'),
                            TextEntry::make('darci.darci')->label('RACI'),
                            TextEntry::make('peran.peran')->label('Responsibility'),
                            TextEntry::make('unit_bagian_terkait')->label('Division Involved'),
                            TextEntry::make('keterangan')->label('Note')->placeholder('-'),
                        ])
                        ->columns(2)
                        ->label('')
                        ->placeholder('Doesn\'t have any actor'),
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
                                    ->label(fn($record) => '⚠️ Revision From ' . strtoupper($record->user->name ?? 'KEPALA UNIT'))
                                    ->color('danger')
                                    ->weight('bold')
                                    ->columnSpan(1),

                                // A "See History" Action button inside the alert
                                Action::make('viewHistory')
                                    ->label('View History ' . $title)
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
