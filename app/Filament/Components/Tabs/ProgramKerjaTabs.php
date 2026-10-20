<?php

namespace App\Filament\Components\Tabs;

use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Filament\Components\Section\LayoutWithRevisionSection;
use App\Filament\Components\Fields\StatusKepemilikanText;
use App\Utils\Budget\AnggaranLinkHelper;
use App\Utils\ProgramKerja\ColoringNamaProgramKerjaBasedOnPriority;
use App\Utils\Budget\DisplayBudgetWithJustifyContentHelper;
use App\Models\BiWeeklyDates;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Log as FacadesLog;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

class ProgramKerjaTabs
{
    /**
     * @param  mixed  $user  (kalau dipakai StatusKepemilikanText::textEntry($user))
     * @param  mixed  $tab  (untuk activeTab logic kamu sekarang)
     *
     Panggil satu
     Tabs::make('Tabs')
    ->tabs([
        ProgramKerjaTabs::only('outcome'),
    ])
    ->columnSpanFull();

    Panggil beberapa
    Tabs::make('Tabs')
    ->tabs(
        ProgramKerjaTabs::subset([
            'informasi',
            'outcome',
            'budget',
        ], $user)
    )
    ->columnSpanFull();
     */
    public static function make($user = null, $tab = null, $vertical = false): Tabs
    {
        return Tabs::make('Tabs')
            ->tabs(self::tabs($user))
            ->activeTab(fn() => filled($tab) ? 6 : 1)
            ->columnSpanFull()
            ->vertical(function () use ($vertical) {
                return $vertical;
            });
    }

    public static function tabs($user = null, $edit = false): array
    {
        return [
            self::informasiProjectTab($user),
            self::outcomeTab(),
            self::tanggalPelaksanaanDesignTab(),
            self::tanggalPelaksanaanPlanningTab($edit),
            self::projectPhaseTab(),
            self::raciTab(),
            self::projectBudgetDesignTab(),
            self::projectBudgetPlanningTab(),
            self::overlapDateTab(),
        ];
    }

    // =========================
    // TAB DEFINITIONS (pecah biar rapi)
    // =========================

    protected static function informasiProjectTab($user = null): Tab
    {
        return Tab::make('Informasi Project')
            ->badge(function ($record) {
                $jumlah = $record->revisiProgramKerja
                    ->where('bagian_yang_perlu_direvisi', 'Informasi project')
                    ->count();

                if ($jumlah > 0 && in_array($record->status_approval, StatusApproval::allStatus())) {
                    return $jumlah;
                }

                return null;
            })
            ->schema([
                // IMPORTANT:
                // ganti self::layoutWithRevision(...) jadi panggil class helper lain
                // atau trait yang punya method layoutWithRevision
                LayoutWithRevisionSection::make(
                    'Informasi project',
                    'Informasi project',
                    [
                        Group::make()->schema([
                            TextEntry::make('nama_program_kerja')
                                ->state(fn($record) => ColoringNamaProgramKerjaBasedOnPriority::make($record))
                                ->label('Nama project'),
                            TextEntry::make('pic_project')->label('PIC project')
                                ->state(fn($record) => ProgramKerjaPicPicker::get($record) ?? 'Belum ada PIC project'),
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
                                ->multiLineFormat()
                                ->label('Latar belakang kebutuhan / isu'),
                            TextEntry::make('latar_belakang_konteks')
                                ->multiLineFormat()
                                ->label('Latar belakang konteks'),
                        ])->columns(2),
                        Group::make()->schema([

                            TextEntry::make('kelengkapan_data')
                                ->label('Status draft project')
                                ->badge()
                                ->getStateUsing(fn($record) => $record->isComplete() ? 'Lengkap' : 'Belum Lengkap')
                                ->color(fn($record) => $record->isComplete() ? 'success' : 'warning')
                                ->icon(fn($record) => $record->isComplete() ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle')
                                ->tooltip(fn($record) => $record->getIncompleteTooltip()),

                            TextEntry::make('status_approval')
                                ->badge()
                                ->label('Status approval project'),
                            TextEntry::make('kategoriOutcome.kategori_outcome')
                                ->badge()
                                ->label('Kategori Outcome'),
                        ])->columns(3),
                        Group::make()->schema([
                            TextEntry::make('tujuanStrategis.tujuan_strategis')
                                ->label('Strategic Objectives Terkait'),
                        ])->columnSpanFull(),
                        Group::make()->schema([
                            StatusKepemilikanText::textEntry($user),
                            TextEntry::make('kategoriProgramKerja.kategori_program_kerja')
                                ->label('Kategori / Kelompok Project'),
                        ])->columns(2),
                        // TextEntry::make('latar_belakang_konteks')
                        //     ->label('Latar belakang konteks')
                        //     ->columnSpanFull(),
                        TextEntry::make('proker_pembinaan')
                            ->hiddenLabel()
                            ->state(
                                fn($record) => 'Project ' . $record->nama_program_kerja . ' merupakan project pembinaan dan pengembangan guru/karyawan'
                            )
                            ->visible(
                                fn($record) => $record->prokerPengembanganPembinaanHR()->exists()
                            )
                            ->color('success')
                            ->icon('heroicon-o-check-circle'),
                        TextEntry::make('proker_investasi')
                            ->hiddenLabel()
                            ->state(
                                fn($record) => 'Project ' . $record->nama_program_kerja . ' merupakan project investasi'
                            )
                            ->visible(
                                fn($record) => $record->programKerjaInvestasi()->exists()
                            )
                            ->color('info')
                            ->icon('heroicon-o-check-circle'),
                    ],
                )->columnSpanFull(),
            ]);
    }

    protected static function outcomeTab(): Tab
    {
        return Tab::make('Outcome')
            ->badge(function ($record) {
                $jumlah = $record->revisiProgramKerja
                    ->where('bagian_yang_perlu_direvisi', 'Outcome')
                    ->count();

                if ($jumlah > 0 && in_array($record->status_approval, StatusApproval::allStatus())) {
                    return $jumlah;
                }

                return null;
            })
            ->schema([
                LayoutWithRevisionSection::make(
                    'Outcome',
                    'Outcome',
                    [
                        RepeatableEntry::make('outcome')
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
                    ],
                )->columnSpanFull(),
            ]);
    }

    protected static function tanggalPelaksanaanDesignTab(): Tab
    {
        return Tab::make('Tanggal pelaksanaan (Desain)')
            ->badge(function ($record) {
                $jumlah = $record->revisiProgramKerja
                    ->where('bagian_yang_perlu_direvisi', 'Tanggal pelaksanaan event')
                    ->count();

                if ($jumlah > 0 && in_array($record->status_approval, StatusApproval::allStatus())) {
                    return $jumlah;
                }

                return null;
            })
            ->schema([
                LayoutWithRevisionSection::make(
                    'Tanggal pelaksanaan event (Design Phase)',
                    'Tanggal pelaksanaan event',
                    [
                        TextEntry::make('design_data_explanation')
                            ->hiddenLabel()
                            ->state('Design adalah data awal yang disimpan sebagai snapshot sebelum perubahan pada fase Planning. Untuk melihat data terkini yang digunakan pada fase selanjutnya, buka tab Planning.'),
                        Group::make()->schema([
                            TextEntry::make('tanggal_mulai_rentang_program')
                                ->label('Project start date')
                                ->date('d F Y'),
                            TextEntry::make('tanggal_selesai_rentang_program')
                                ->label('Project end date')
                                ->date('d F Y'),
                        ])->columns(2),


                        RepeatableEntry::make('designTanggalPelaksanaanKegiatan')
                            ->hiddenLabel()
                            ->schema([
                                Section::make(fn($get) => $get('nama_kegiatan') ?? 'Event')
                                    ->collapsed()
                                    ->collapsible()
                                    ->schema([
                                        Group::make()
                                            ->schema([
                                                TextEntry::make('id')
                                                    ->hidden(),
                                                TextEntry::make('nama_kegiatan')
                                                    ->label('Event'),
                                                TextEntry::make('frekuensi')
                                                    ->label('Frekuensi pelaksanaan event')
                                                    ->belowContent(function ($state, Get $get, $record) {
                                                        $frekuensiVal = is_object($state) ? $state->value : $state;
                                                        if ($frekuensiVal == 4) {
                                                            $biWeeklyDate = $record?->biWeeklyDates;
                                                            if ($biWeeklyDate) {
                                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                                            }
                                                        }

                                                        return null;
                                                    }),
                                            ])->columns(2),
                                        Group::make()
                                            ->schema([
                                                TextEntry::make('pelaksanaan_termasuk_hari_weekend')
                                                    ->hiddenLabel()
                                                    ->formatStateUsing(
                                                        fn() => 'Pelaksanaan event termasuk di hari weekend'
                                                    )
                                                    ->visible(
                                                        function ($state) {
                                                            return $state === 1;
                                                        }
                                                    )
                                                    ->color('info')
                                                    ->icon('heroicon-o-check-circle'),
                                            ])->columns(2),
                                        Group::make()->schema([
                                            TextEntry::make('tanggal_mulai_kegiatan')
                                                ->label('Event start date')
                                                ->date('d F Y'),
                                            TextEntry::make('tanggal_selesai_kegiatan')
                                                ->label('Event end date')
                                                ->date('d F Y'),
                                        ])->columns(2),
                                        Group::make()->schema([
                                            TextEntry::make('jam_mulai')
                                                ->label('Jam mulai event'),
                                            TextEntry::make('jam_selesai')
                                                ->label('Jam selesai event'),
                                        ])->columns(2),
                                        RepeatableEntry::make('sasaranPeserta')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Peserta event'),
                                                TableColumn::make('Jumlah peserta'),
                                            ])
                                            ->schema([
                                                TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                                TextEntry::make('jumlah_peserta')->label('Jumlah peserta'),
                                            ])
                                            ->placeholder('Event tidak memiliki peserta'),
                                    ]),
                            ])
                            ->label('')
                            ->placeholder('Project tidak memiliki tanggal pelaksanaan event Desain'),
                    ],
                ),
            ]);
    }

    protected static function tanggalPelaksanaanPlanningTab(bool $edit): Tab
    {
        return Tab::make('Tanggal pelaksanaan (Perencanaan)')
            ->schema([
                TextEntry::make('planning_data_explanation')
                    ->hiddenLabel()
                    ->state('Planning menampilkan data terkini setelah pembaruan dan menjadi acuan fase selanjutnya. Data yang tampil belum tentu proposalnya sudah disetujui. Filter Proposal Disetujui hanya membatasi daftar event di tab ini; bukan penanda seluruh perencanaan per periode telah selesai.'),
                \Filament\Schemas\Components\Actions::make([
                    Action::make('filterApprovedPlanningProposals')
                        ->label(fn ($livewire) => $livewire->onlyApprovedPlanningProposals
                            ? 'Proposal Disetujui: Aktif'
                            : 'Proposal Disetujui: Nonaktif')
                        ->icon('heroicon-o-funnel')
                        ->color(fn ($livewire) => $livewire->onlyApprovedPlanningProposals ? 'primary' : 'gray')
                        ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja)
                        ->action(function ($livewire): void {
                            $livewire->onlyApprovedPlanningProposals = !$livewire->onlyApprovedPlanningProposals;
                        }),
                ]),
                Group::make()->schema([
                    TextEntry::make('tanggal_mulai_rentang_program')
                        ->label('Project start date')
                        ->date('d F Y'),
                    TextEntry::make('tanggal_selesai_rentang_program')
                        ->label('Project end date')
                        ->date('d F Y'),
                ])->columns(2),

                RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                    ->hiddenLabel()
                    ->state(function ($record, $livewire) {
                        $query = $record->tanggalPelaksanaanKegiatan();

                        if ($livewire instanceof \App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja
                            && $livewire->onlyApprovedPlanningProposals) {
                            $query->whereHas('approvalProposal', fn ($proposal) => $proposal
                                ->whereIn('status_approved', \App\Enums\StatusApprovalProposal::readyForPersiapan()));
                        }

                        return $query->get();
                    })
                    ->schema([
                        Section::make(function ($record) {
                            $budget = '';
                            if ($record && method_exists($record, 'anggaranProgramKerja')) {
                                $adaBudget = $record->anggaranProgramKerja()->exists();
                                if ($adaBudget) {
                                    $budget = " - Budget: " . \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($record->anggaranProgramKerja()->sum('total_budget_line'));
                                }
                            }
                            return ($record?->nama_kegiatan ?? 'Event') . $budget;
                        })
                            ->collapsed()
                            ->collapsible()
                            ->schema([
                                Group::make()
                                    ->schema([
                                        TextEntry::make('id')
                                            ->hidden(),
                                        TextEntry::make('nama_kegiatan')
                                            ->belowContent(function ($record) {
                                                return $record->nama_sub_kegiatan ?? null;
                                            })
                                            ->label('Event'),
                                        TextEntry::make('employee.nama')
                                            ->placeholder('Belum diset')
                                            ->label('PIC Event'),
                                        TextEntry::make('lokasi_kegiatan')
                                            ->placeholder('Tidak di set')
                                            ->label('Lokasi event'),
                                        TextEntry::make('frekuensi')
                                            ->label('Frekuensi pelaksanaan event')
                                            ->belowContent(function ($state, Get $get) {
                                                $idEvent = $get('id');
                                                $frekuensiVal = is_object($state) ? $state->value : $state;
                                                if ($frekuensiVal == 4) {
                                                    $biWeeklyDate = BiWeeklyDates::where('id_tgl_event', $idEvent)->first();
                                                    if ($biWeeklyDate) {
                                                        return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                                    }
                                                }

                                                return null;
                                            })
                                            ->suffixAction(
                                                Action::make('edit_event')
                                                    ->label('Edit event ini')
                                                    ->button()
                                                    ->visible(function () use ($edit) {
                                                        return $edit;
                                                    })
                                            )
                                            ->suffixAction(
                                                Action::make('submit_event')
                                                    ->color('info')
                                                    ->label('Submit event ini')
                                                    ->button()
                                                    ->visible(function () use ($edit) {
                                                        return $edit;
                                                    })
                                                    ->requiresConfirmation()
                                                    ->modalHeading('Hapus Catatan?')
                                                    ->action(function ($state) {
                                                        dd($state);
                                                    })
                                            ),
                                    ])->columns(2),
                                Group::make()
                                    ->schema([
                                        TextEntry::make('pelaksanaan_termasuk_hari_weekend')
                                            ->hiddenLabel()
                                            ->formatStateUsing(
                                                fn() => 'Pelaksanaan event termasuk di hari weekend'
                                            )
                                            ->visible(
                                                function ($state) {
                                                    return $state === 1;
                                                }
                                            )
                                            ->color('info')
                                            ->icon('heroicon-o-check-circle'),
                                    ])->columns(2),
                                Group::make()
                                    ->hidden(function (TanggalPelaksanaanKegiatan $record) {
                                        return StatusFrekuensi::isMultiTanggalValue($record->frekuensi);
                                    })
                                    ->schema([
                                        TextEntry::make('tanggal_mulai_kegiatan')
                                            ->label('Event start date')
                                            ->date('d F Y'),
                                        TextEntry::make('tanggal_selesai_kegiatan')
                                            ->label('Event end date')
                                            ->date('d F Y'),
                                        TextEntry::make('jam_mulai')
                                            ->label('Jam mulai event'),
                                        TextEntry::make('jam_selesai')
                                            ->label('Jam selesai event'),
                                    ])->columns(2),
                                Group::make()
                                    ->visible(function (TanggalPelaksanaanKegiatan $record) {
                                        return StatusFrekuensi::isMultiTanggalValue($record->frekuensi);
                                    })
                                    ->schema([
                                        RepeatableEntry::make('tanggalFrekuensiPelaksanaanProject')
                                            ->label('Tanggal pelaksaan')
                                            ->table([
                                                TableColumn::make('Event start date'),
                                                TableColumn::make('Event end date'),
                                                TableColumn::make('Jam mulai'),
                                                TableColumn::make('Jam selesai'),
                                            ])
                                            ->schema([
                                                TextEntry::make('tanggal_mulai')
                                                    ->label('Event start date')
                                                    ->date('d M Y'),
                                                TextEntry::make('tanggal_selesai')
                                                    ->label('Event end date')
                                                    ->date('d M Y'),
                                                TextEntry::make('jam_mulai')
                                                    ->label('Jam mulai'),
                                                TextEntry::make('jam_selesai')
                                                    ->label('Jam selesai'),
                                            ]),
                                    ])->columnSpanFull(),
                                RepeatableEntry::make('kegiatanOutputKunci')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Output kunci'),
                                    ])
                                    ->schema([
                                        TextEntry::make('output_kunci_label')->label('Output kunci'),
                                    ])
                                    ->placeholder('Event tidak memiliki output kunci'),
                                RepeatableEntry::make('sasaranPeserta')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Peserta event'),
                                        TableColumn::make('Jumlah peserta'),
                                    ])
                                    ->schema([
                                        TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                        TextEntry::make('jumlah_peserta')->label('Jumlah peserta'),
                                    ])
                                    ->placeholder('Event tidak memiliki peserta'),
                            ]),
                    ])
                    ->label('')
                    ->placeholder(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja
                        && $livewire->onlyApprovedPlanningProposals
                            ? 'Tidak ada event dengan proposal yang sudah disetujui.'
                            : 'Project tidak memiliki tanggal pelaksanaan event'),
            ]);
    }

    protected static function projectPhaseTab(): Tab
    {
        return Tab::make('Project phase')
            ->badge(function ($record) {
                $jumlah = $record->revisiProgramKerja
                    ->where('bagian_yang_perlu_direvisi', 'Phase project')
                    ->count();

                if ($jumlah > 0 && in_array($record->status_approval, StatusApproval::allStatus())) {
                    return $jumlah;
                }

                return null;
            })
            ->schema([
                LayoutWithRevisionSection::make(

                    'Project phase',
                    'Phase project',
                    [
                        Tabs::make('fase_tabs')
                            ->tabs(function ($record) {
                                // ambil relasi faseProgramKerja milik ProgramKerja
                                $fases = $record->faseProgramKerja ?? collect();

                                // kalau kosong, tetap render 1 tab biar tidak blank (opsional)
                                if ($fases->isEmpty()) {
                                    return [
                                        Tab::make('Tidak ada phase')
                                            ->schema([
                                                TextEntry::make('dummy')
                                                    ->label('')
                                                    ->state('Project tidak memiliki phase'),
                                            ]),
                                    ];
                                }

                                return $fases->map(function ($faseProgramKerja, $idx) {
                                    // label tab dari nama fase (fallback kalau null)
                                    $faseLabel = data_get($faseProgramKerja, 'faseAktifitas.fase') ?? ('Phase #' . ($idx + 1));

                                    return Tab::make($idx + 1 . '. ' . $faseLabel . ' Phase')
                                        ->badge(fn() => ($faseProgramKerja->aktivitasKunci?->count() ?? 0) ?: null)
                                        ->schema([

                                            // aktivitasKunci milik fase ini
                                            RepeatableEntry::make('aktivitasKunci')
                                                // ambil state dari $faseProgramKerja, bukan dari $record
                                                ->state(fn() => $faseProgramKerja->aktivitasKunci ?? [])
                                                ->columns(2)
                                                ->hiddenLabel()
                                                ->table([
                                                    TableColumn::make('Activity'),
                                                    TableColumn::make('Activity Output'),
                                                ])
                                                ->schema([
                                                    TextEntry::make('aktivitas_kunci')
                                                        ->label('Activity'),
                                                    TextEntry::make('output_kunci')
                                                        ->label('Activity Output'),
                                                ])
                                                ->placeholder("{$faseLabel} phase tidak memiliki activity"),
                                        ]);
                                })->values()->all();
                            }),
                    ],
                )->columnSpanFull(),
            ]);
    }

    protected static function raciTab(): Tab
    {
        return Tab::make('RACI')
            ->badge(function ($record) {
                $jumlah = $record->revisiProgramKerja
                    ->where('bagian_yang_perlu_direvisi', 'Raci')
                    ->count();

                if ($jumlah > 0 && in_array($record->status_approval, StatusApproval::allStatus())) {
                    return $jumlah;
                }

                return null;
            })
            ->schema([
                LayoutWithRevisionSection::make(

                    'Aktor',
                    'Raci',
                    [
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
                    ],
                )->columnSpanFull(),
            ]);
    }

    protected static function projectBudgetPlanningTab(): Tab
    {
        return Tab::make('Project budget (Perencanaan)')
            ->schema([
                TextEntry::make('total_budget')
                    ->label('Total budget')
                    ->weight('bold')
                    ->default('Rp 0')
                    ->belowContent(function ($state, $record) {
                        if ($state == 'Rp 0') {
                            return AnggaranLinkHelper::make($record);
                        } else {
                            return AnggaranLinkHelper::make(
                                record: $record,
                                isEdit: true
                            );
                        }
                    })
                    ->color('primary'),
                RepeatableEntry::make('budgetGroupedTanggalPelaksanaanKegiatan')
                    ->hiddenLabel()
                    ->schema([
                        Section::make(function ($get) {

                            $fullString = $get('nama_kegiatan') ?? 'Event';

                            return DisplayBudgetWithJustifyContentHelper::render($fullString);
                        })
                            ->collapsed()
                            ->collapsible()
                            ->schema([
                                TextEntry::make('nama_kegiatan')
                                    ->hiddenLabel()
                                    ->hidden()
                                    ->weight('bold')
                                    ->color('primary'),
                                RepeatableEntry::make('budgetCategories')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('nama_kategori')
                                            ->formatStateUsing(function ($state) {
                                                return DisplayBudgetWithJustifyContentHelper::render($state, 'end');
                                            })
                                            ->hiddenLabel()
                                            ->weight('bold')
                                            ->color('info'),
                                        RepeatableEntry::make('items')
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Budget item'),
                                                TableColumn::make('Rate'),
                                                TableColumn::make('Keterangan'),
                                                TableColumn::make('Sumber'),
                                                TableColumn::make('Qty'),
                                                TableColumn::make('Freq'),
                                                TableColumn::make('Vol'),
                                                TableColumn::make('Total'),
                                            ])
                                            ->schema([
                                                TextEntry::make('nama_item_anggaran')
                                                    ->label('Item Budget')
                                                    ->placeholder('-'),
                                                TextEntry::make('harga_satuan')
                                                    ->label('Rate')
                                                    ->html()
                                                    ->placeholder('-'),
                                                TextEntry::make('keterangan')
                                                    ->label('Keterangan')
                                                    ->placeholder('-'),
                                                TextEntry::make('sumber_dana')
                                                    ->label('Sumber')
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
                                                    ->placeholder('-'),
                                            ]),
                                    ]),
                            ]),
                    ])
                    ->label('')
                    ->placeholder('Project tidak memiliki tanggal pelaksanaan event'),
            ]);
    }

    protected static function projectBudgetDesignTab(): Tab
    {
        return Tab::make('Project budget (Desain)')
            ->badge(function ($record) {
                $jumlah = $record->revisiProgramKerja
                    ->where('bagian_yang_perlu_direvisi', 'Budget project')
                    ->count();

                if ($jumlah > 0 && in_array($record->status_approval, StatusApproval::allStatus())) {
                    return $jumlah;
                }

                return null;
            })
            ->schema([
                LayoutWithRevisionSection::make(

                    'Event budget distribution (Design Phase)',
                    'Budget project',
                    [
                        TextEntry::make('total_design_budget')
                            ->label('Total budget awal')
                            ->weight('bold')
                            ->default('Rp 0')
                            ->color('primary'),
                        RepeatableEntry::make('designBudgetGroupedTanggalPelaksanaanKegiatan')
                            ->hiddenLabel()
                            ->schema([
                                Section::make(function ($get) {

                                    $fullString = $get('nama_kegiatan') ?? 'Event';

                                    return DisplayBudgetWithJustifyContentHelper::render($fullString);
                                })
                                    ->collapsed()
                                    ->collapsible()
                                    ->schema([
                                        TextEntry::make('nama_kegiatan')
                                            ->hiddenLabel()
                                            ->hidden()
                                            ->weight('bold')
                                            ->color('primary'),
                                        RepeatableEntry::make('budgetCategories')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextEntry::make('nama_kategori')
                                                    ->formatStateUsing(function ($state) {
                                                        return DisplayBudgetWithJustifyContentHelper::render($state, 'end');
                                                    })
                                                    ->hiddenLabel()
                                                    ->weight('bold')
                                                    ->color('info'),
                                                RepeatableEntry::make('items')
                                                    ->hiddenLabel()
                                                    ->table([
                                                        TableColumn::make('Budget item'),
                                                        TableColumn::make('Rate'),
                                                        TableColumn::make('Keterangan'),
                                                        TableColumn::make('Sumber'),
                                                        TableColumn::make('Qty'),
                                                        TableColumn::make('Freq'),
                                                        TableColumn::make('Vol'),
                                                        TableColumn::make('Total'),
                                                    ])
                                                    ->schema([
                                                        TextEntry::make('nama_item_anggaran')
                                                            ->label('Item Budget')
                                                            ->placeholder('-'),
                                                        TextEntry::make('harga_satuan')
                                                            ->label('Rate')
                                                            ->html()
                                                            ->placeholder('-'),
                                                        TextEntry::make('keterangan')
                                                            ->label('Keterangan')
                                                            ->placeholder('-'),
                                                        TextEntry::make('sumber_dana')
                                                            ->label('Sumber')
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
                                                            ->placeholder('-'),
                                                    ]),
                                            ]),
                                    ]),
                            ])
                            ->label('')
                            ->placeholder('Project tidak memiliki tanggal pelaksanaan event'),
                    ],
                ),
            ]);
    }



    protected static function overlapDateTab(): Tab
    {
        return Tab::make('Overlap date')
            ->badge(function ($record) {
                $groups = $record->overlapDate ?? [];

                $jumlah = 0;
                foreach ($groups as $g) {
                    foreach (($g['categories'] ?? []) as $cat) {
                        $jumlah += is_array($cat['items'] ?? null) ? count($cat['items']) : 0;
                    }
                }

                return $jumlah > 0 ? $jumlah : null;
            })
            ->schema([
                Tabs::make('overlap_categories_tabs')
                    ->tabs(function ($record) {
                        $groups = $record->overlapDate ?? [];

                        // Map label & urutan tab
                        $catMeta = [
                            'event' => 'Event',
                            'activity' => 'Activity',
                            'school_hours' => 'Jam Sekolah',
                            'holiday' => 'Hari Libur',
                            'foundation' => 'Agenda Yayasan',
                            'other' => 'Lainnya',
                        ];

                        // siapkan bucket per kategori
                        $bucket = [];
                        foreach (array_keys($catMeta) as $k) {
                            $bucket[$k] = [
                                'count' => 0,
                                'rows' => [], // per event yang punya konflik di kategori ini
                            ];
                        }

                        // Distribusikan event-group ke bucket kategori
                        foreach ($groups as $g) {
                            $title = $g['title'] ?? '-';
                            $meta = $g['meta'] ?? [];

                            $tglMulai = $meta['tanggal_mulai_kegiatan'] ?? '-';
                            $tglSelesai = $meta['tanggal_selesai_kegiatan'] ?? '-';
                            $jamMulai = $meta['jam_mulai'] ?? '-';
                            $jamSelesai = $meta['jam_selesai'] ?? '-';

                            $peserta = $meta['participant_jenjang_names'] ?? [];
                            $pesertaLine = is_array($peserta) && count($peserta) ? implode(', ', $peserta) : '-';

                            $metaLine = "{$tglMulai} {$jamMulai} — {$tglSelesai} {$jamSelesai}\nPeserta: {$pesertaLine}";

                            foreach (($g['categories'] ?? []) as $cat) {
                                $key = $cat['key'] ?? null;
                                $items = $cat['items'] ?? [];

                                if (! $key || ! isset($bucket[$key])) {
                                    $key = 'other';
                                }

                                if (! is_array($items) || count($items) === 0) {
                                    continue;
                                }

                                $bucket[$key]['count'] += count($items);

                                $bucket[$key]['rows'][] = [
                                    'event_title' => $title,
                                    'event_meta_line' => $metaLine,
                                    'items' => array_values($items),
                                ];
                            }
                        }

                        // Render tabs
                        return collect($catMeta)->map(function ($label, $key) use ($bucket) {
                            $rows = $bucket[$key]['rows'] ?? [];
                            $count = (int) ($bucket[$key]['count'] ?? 0);

                            return Tab::make($label)
                                ->badge($count > 0 ? $count : null)
                                ->schema([
                                    Section::make("Konflik: {$label}")
                                        ->schema([
                                            // per event yang punya konflik di kategori ini
                                            RepeatableEntry::make("overlap_cat_rows_{$key}")
                                                ->hiddenLabel()
                                                ->state(fn() => $rows)
                                                ->schema([
                                                    TextEntry::make('event_title')
                                                        ->hiddenLabel()
                                                        ->weight('bold')
                                                        ->columnSpanFull(),

                                                    TextEntry::make('event_meta_line')
                                                        ->hiddenLabel()
                                                        ->formatStateUsing(fn($state) => $state ?? '')
                                                        ->columnSpanFull(),

                                                    RepeatableEntry::make('items')
                                                        ->hiddenLabel()
                                                        ->schema([
                                                            TextEntry::make('label')
                                                                ->hiddenLabel()
                                                                ->weight('bold')
                                                                ->columnSpanFull(),

                                                            TextEntry::make('text')
                                                                ->hiddenLabel()
                                                                ->columnSpanFull(),

                                                            TextEntry::make('participant_jenjang_name')
                                                                ->hiddenLabel()
                                                                ->visible(fn($state) => ! empty($state))
                                                                ->formatStateUsing(fn($state) => "Jadwal beririsan untuk: {$state}")
                                                                ->columnSpanFull(),
                                                        ])
                                                        ->columnSpanFull(),
                                                ])
                                                ->placeholder("Tidak ada konflik untuk kategori {$label}.")
                                                ->columnSpanFull(),
                                        ])
                                        ->columns(1)
                                        ->columnSpanFull(),
                                ]);
                        })->values()->all();
                    }),
            ]);
    }

    public static function only(string $tab, $user = null, $edit = false): Tab
    {
        return match ($tab) {
            'informasi' => self::informasiProjectTab($user),
            'outcome' => self::outcomeTab(),
            'tanggal' => self::tanggalPelaksanaanTab($edit),
            'phase' => self::projectPhaseTab(),
            'raci' => self::raciTab(),
            'budget' => self::projectBudgetTab(),
            'overlap' => self::overlapDateTab(),
            default => throw new InvalidArgumentException("Tab {$tab} tidak dikenal"),
        };
    }

    public static function subset(array $tabs, $user = null): array
    {
        return collect($tabs)
            ->map(fn($tab) => self::only($tab, $user))
            ->values()
            ->all();
    }
}
