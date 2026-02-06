<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use App\Filament\Components\StatusKepemilikanText;
use App\Filament\Helpers\AnggaranLinkHelper;
use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $user = Auth::user();
        $tab = Request::query('tab');

        return $schema
            ->schema([
                Section::make('Catatan Pengajuan')
                    ->icon('heroicon-m-information-circle')
                    ->visible(fn ($record) => $record->catatanProgramKerja->where('status', 1)->isNotEmpty())
                    ->extraAttributes([
                        'style' => 'background-color: #eff6ff; border: 1px solid #dbeafe; border-left: 6px solid #3b82f6;',
                    ])
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        RepeatableEntry::make('catatanProgramKerja')
                            ->state(
                                fn ($record) => $record->catatanProgramKerja()
                                    ->where('status', 1)
                                    ->get()
                            )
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
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Informasi Project')
                            ->badge(function ($record) {
                                $jumlah = $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', 'Informasi project')->count();
                                if ($jumlah > 0) {
                                    return $jumlah;
                                }

                                return null;
                            })
                            ->schema([
                                self::layoutWithRevision('Informasi project', 'Informasi project', [
                                    Group::make()->schema([
                                        TextEntry::make('nama_program_kerja')->label('Nama project'),
                                        TextEntry::make('pic_project')->label('PIC project')
                                            ->state(fn ($record) => $record->aktor->where('id_peran', 16)->first()->employee->nama ?? 'Belum ada PIC project'),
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
                                        StatusKepemilikanText::textEntry($user),
                                    ])->columns(3),
                                    Group::make()->schema([

                                        TextEntry::make('kelengkapan_data')
                                            ->label('Status draft project')
                                            ->badge()
                                            ->getStateUsing(fn ($record) => $record->isComplete() ? 'Lengkap' : 'Belum Lengkap')
                                            ->color(fn ($record) => $record->isComplete() ? 'success' : 'warning')
                                            ->icon(fn ($record) => $record->isComplete() ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle')
                                            ->tooltip(fn ($record) => $record->getIncompleteTooltip()),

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
                                    // TextEntry::make('latar_belakang_konteks')
                                    //     ->label('Latar belakang konteks')
                                    //     ->columnSpanFull(),
                                    TextEntry::make('proker_pembinaan')
                                        ->hiddenLabel()
                                        ->state(
                                            fn ($record) => 'Project '.$record->nama_program_kerja.' merupakan project pembinaan dan pengembangan Human Resource Division'
                                        )
                                        ->visible(
                                            fn ($record) => $record->prokerPengembanganPembinaanHR()->exists()
                                        )
                                        ->color('success')
                                        ->icon('heroicon-o-check-circle'),
                                ])->columnSpanFull(),
                            ]),
                        Tab::make('Outcome')
                            ->badge(function ($record) {
                                $jumlah = $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', 'Outcome')->count();
                                if ($jumlah > 0) {
                                    return $jumlah;
                                }

                                return null;
                            })
                            ->schema([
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
                            ]),
                        Tab::make('Tanggal pelaksanaan project')
                            ->badge(function ($record) {
                                $jumlah = $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', 'Tanggal pelaksanaan event')->count();
                                if ($jumlah > 0) {
                                    return $jumlah;
                                }

                                return null;
                            })
                            ->schema([
                                self::layoutWithRevision('Tanggal pelaksanaan event', 'Tanggal pelaksanaan event', [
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
                                        ->table([
                                            TableColumn::make('Nama event'),
                                            TableColumn::make('Event start date'),
                                            TableColumn::make('Event end date'),
                                        ])
                                        ->schema([
                                            TextEntry::make('nama_kegiatan')->label('Event'),
                                            TextEntry::make('tanggal_mulai_kegiatan')
                                                ->label('Event start date')
                                                ->dateTime('d F Y H:i'),
                                            TextEntry::make('tanggal_selesai_kegiatan')
                                                ->label('Event end date')
                                                ->dateTime('d F Y H:i'),
                                        ])

                                        ->label('')
                                        ->placeholder('Project tidak memiliki tanggal pelaksanaan event'),
                                ]),
                            ]),
                        Tab::make('Sasaran peserta')
                            ->badge(function ($record) {
                                $jumlah = $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', 'Sasaran peserta')->count();
                                if ($jumlah > 0) {
                                    return $jumlah;
                                }

                                return null;
                            })
                            ->schema([
                                self::layoutWithRevision('Sasaran peserta', 'Sasaran peserta', [
                                    RepeatableEntry::make('sasaranPeserta')
                                        ->hiddenLabel()
                                        ->table([
                                            TableColumn::make('Jumlah peserta'),
                                            TableColumn::make('Satuan peserta'),
                                            TableColumn::make('Jenjang peserta'),
                                        ])
                                        ->schema([
                                            TextEntry::make('jumlah_peserta')->label('Jumlah peserta'),
                                            TextEntry::make('satuanPeserta.satuan_peserta')->label('Peserta'),
                                            TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                        ])
                                        ->columns(2)
                                        ->placeholder('Project tidak memiliki peserta'),
                                ]),
                            ]),
                        Tab::make('Project phase')
                            ->badge(function ($record) {
                                $jumlah = $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', 'Phase project')->count();
                                if ($jumlah > 0) {
                                    return $jumlah;
                                }

                                return null;
                            })
                            ->schema([
                                self::layoutWithRevision('Project phase', 'Phase project', [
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
                                                $faseLabel = data_get($faseProgramKerja, 'faseAktifitas.fase') ?? ('Phase #'.($idx + 1));

                                                return Tab::make($idx + 1 .'. '.$faseLabel.' Phase')
                                                    ->badge(fn () => ($faseProgramKerja->aktivitasKunci?->count() ?? 0) ?: null)
                                                    ->schema([

                                                        // aktivitasKunci milik fase ini
                                                        RepeatableEntry::make('aktivitasKunci')
                                                            // ambil state dari $faseProgramKerja, bukan dari $record
                                                            ->state(fn () => $faseProgramKerja->aktivitasKunci ?? [])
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
                                ])->columnSpanFull(),
                            ]),
                        // ->schema([
                        //     self::layoutWithRevision('Project phase', 'Phase project', [
                        //         RepeatableEntry::make('faseProgramKerja')
                        //             // ->label('Project phase')
                        //             ->hiddenLabel()
                        //             ->schema([
                        //                 Group::make()->schema([
                        //                     TextEntry::make('faseAktifitas.fase')
                        //                         ->label('Phase : '),
                        //                     // TextEntry::make('keterangan')
                        //                     //     ->label('Keterangan Fase'),
                        //                 ])->columns(1),

                        //                 RepeatableEntry::make('aktivitasKunci')
                        //                     ->columns(2)
                        //                     ->hiddenLabel()
                        //                     ->table([
                        //                         TableColumn::make('Activity'),
                        //                         TableColumn::make('Activity Output'),
                        //                     ])
                        //                     ->schema([
                        //                         TextEntry::make('aktivitas_kunci')
                        //                             ->label('Activity'),
                        //                         TextEntry::make('output_kunci')
                        //                             ->label('Activity Output'),
                        //                         // TextEntry::make('keterangan')
                        //                         //     ->label('Keterangan')
                        //                         //     ->default('-'),
                        //                     ])
                        //                     ->placeholder('Phase ini tidak memiliki activity'),
                        //             ])
                        //             ->columns(1)
                        //             ->placeholder('Project tidak memiliki phase'),
                        //     ])->columnSpanFull(),
                        // ]),
                        Tab::make('RACI')
                            ->badge(function ($record) {
                                $jumlah = $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', 'Raci')->count();
                                if ($jumlah > 0) {
                                    return $jumlah;
                                }

                                return null;
                            })
                            ->schema([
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
                            ]),
                        Tab::make('Project budget')
                            ->badge(function ($record) {
                                $jumlah = $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', 'Budget project')->count();
                                if ($jumlah > 0) {
                                    return $jumlah;
                                }

                                return null;
                            })
                            ->schema([
                                self::layoutWithRevision('Event budget distribution', 'Budget project', [
                                    TextEntry::make('total_budget')
                                        ->label('Total budget')
                                        ->weight('bold')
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
                                    // RepeatableEntry::make('kategoriGroupedDetail')
                                    //     ->hiddenLabel()
                                    //     ->schema([
                                    //         Section::make()
                                    //             ->heading(function (Get $get) {
                                    //                 return $get('nama_kategori');
                                    //             })
                                    //             ->collapsed()
                                    //             ->collapsible()
                                    //             ->schema([
                                    //                 TextEntry::make('nama_kategori')
                                    //                     ->hiddenLabel()
                                    //                     ->hidden()
                                    //                     ->weight('bold')
                                    //                     ->color('info'),
                                    //                 RepeatableEntry::make('items')
                                    //                     ->hiddenLabel()
                                    //                     ->table([
                                    //                         TableColumn::make('Budget item'),
                                    //                         TableColumn::make('Rate'),
                                    //                         TableColumn::make('Keterangan'),
                                    //                         TableColumn::make('Qty'),
                                    //                         TableColumn::make('Freq'),
                                    //                         TableColumn::make('Vol'),
                                    //                         TableColumn::make('Total'),
                                    //                     ])
                                    //                     ->schema([
                                    //                         TextEntry::make('nama_item_anggaran')
                                    //                             ->label('Item Anggaran')
                                    //                             ->placeholder('-'),
                                    //                         TextEntry::make('harga_satuan')
                                    //                             ->label('Rate')
                                    //                             ->html()
                                    //                             ->placeholder('-'),
                                    //                         TextEntry::make('keterangan')
                                    //                             ->label('Keterangan')
                                    //                             ->placeholder('-'),

                                    //                         TextEntry::make('qty')->label('Q1')
                                    //                             ->numeric()
                                    //                             ->placeholder('-'),

                                    //                         TextEntry::make('freq')->label('Q2')
                                    //                             ->numeric()
                                    //                             ->placeholder('-'),

                                    //                         TextEntry::make('vol')->label('Q3')
                                    //                             ->numeric()
                                    //                             ->placeholder('-'),

                                    //                         TextEntry::make('total_budget_line')
                                    //                             ->label('Total')
                                    //                             ->money('IDR', locale: 'id')
                                    //                             ->placeholder('-')
                                    //                     ]),
                                    //             ])->columnSpanFull(),
                                    //     ])
                                    //     ->columnSpanFull(),
                                    RepeatableEntry::make('budgetGroupedTanggalPelaksanaanKegiatan')
                                        ->hiddenLabel()
                                        ->schema([
                                            Section::make(function ($get) {

                                                $fullString = $get('nama_kegiatan') ?? 'Event';

                                                if (Str::contains($fullString, ' : ')) {
                                                    $title = Str::beforeLast($fullString, ' : ');
                                                    $money = Str::afterLast($fullString, ' : ');
                                                } else {

                                                    $title = $fullString;
                                                    $money = '';
                                                }

                                                return new HtmlString("
                                                            <div style=\"
                                                                display: flex; 
                                                                justify-content: space-between; 
                                                                align-items: center; 
                                                                width: 100%; 
                                                                padding-right: 40px; /* Space for the arrow icon */
                                                            \">
                                                                <span style=\"
                                                                    overflow: hidden; 
                                                                    text-overflow: ellipsis; 
                                                                    white-space: nowrap;
                                                                    margin-right: 15px;
                                                                \">
                                                                    {$title} :
                                                                </span>

                                                                <span style=\"
                                                                    font-weight: bold; 
                                                                 
                                                                    white-space: nowrap; 
                                                           
                                                                    flex-shrink: 0; /* Prevents money from shrinking */
                                                                \">
                                                                    {$money}
                                                                </span>
                                                            </div>
                                                        ");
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
                                                                ->hiddenLabel()
                                                                ->weight('bold')
                                                                ->color('info')
                                                                ->formatStateUsing(function ($state) {
                                                                    $fullString = $state ?? 'Kategori';

                                                                    if (\Illuminate\Support\Str::contains($fullString, ' : ')) {
                                                                        $title = \Illuminate\Support\Str::beforeLast($fullString, ' : ');
                                                                        $money = \Illuminate\Support\Str::afterLast($fullString, ' : ');
                                                                    } else {
                                                                        $title = $fullString;
                                                                        $money = '';
                                                                    }

                                                                    return new HtmlString("
                                                                                    <div style=\"
                                                                                        display: flex;
                                                                                        justify-content: space-between;
                                                                                        align-items: center;
                                                                                        width: 100%;
                                                                                    \">
                                                                                        <span style=\"
                                                                                            overflow: hidden;
                                                                                            text-overflow: ellipsis;
                                                                                            white-space: nowrap;
                                                                                            margin-right: 12px;
                                                                                        \">
                                                                                            {$title} :
                                                                                        </span>

                                                                                        <span style=\"
                                                                                            font-weight: 600;
                                                                                            white-space: nowrap;
                                                                                            flex-shrink: 0;
                                                                                        \">
                                                                                            ".($money !== '' ? "{$money}" : '').'
                                                                                        </span>
                                                                                    </div>
                                                                                ');
                                                                }),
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
                                                                        ->html()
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
                                                                        ->placeholder('-'),
                                                                ]),
                                                        ]),
                                                ])
                                                ->columnSpanFull(),
                                        ])
                                        ->columnSpanFull(),
                                ])->columnSpanFull(),
                            ]),
                        Tab::make('Overlap date')
                            ->badge(function ($record) {
                                $jumlah = count($record->overlapDate ?? []);

                                return $jumlah > 0 ? $jumlah : null;
                            })

                            ->schema([
                                RepeatableEntry::make('overlapDate')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Overlap date'),
                                    ])
                                    ->schema([
                                        TextEntry::make('text'),
                                    ])
                                    ->columns(2)
                                    ->placeholder('Project ini tidak memiliki tanggal event yang overlap'),
                            ]),
                    ])
                    ->activeTab(function () use ($tab) {
                        if (filled($tab)) {
                            return 7;
                        } else {
                            return 1;
                        }
                    })
                    ->columnSpanFull(),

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

                // Section::make('Status & Waktu')
                //     ->collapsible()
                //     ->schema([
                //         TextEntry::make('created_at')->label('Created At')->dateTime(),
                //         TextEntry::make('updated_at')->label('Updated At')->dateTime(),
                //     ])->columns(2)->columnSpanFull(),
            ]);
    }

    // Buat Repisi

    protected static function layoutWithRevision(string $title, string $revisionKey, array $schema): Group
    {
        return Group::make()->schema([
            // 1. REVISION ALERT
            Section::make()
                ->visible(fn ($record) => self::hasRevision($record, $revisionKey)) // Aktifkan kembali visibility
                ->extraAttributes([
                    'style' => 'background-color: #fef2f2; border: 1px solid #fee2e2; border-left: 6px solid #ef4444; margin-bottom: -1rem; position: relative; z-index: 10;',
                ])
                ->schema([
                    RepeatableEntry::make('revisi_notes_'.str($revisionKey)->slug())
                        ->state(fn ($record) => $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', $revisionKey)->where('status_revisi', 1))
                        ->hiddenLabel()
                        ->schema([
                            Grid::make(2)->schema([
                                TextEntry::make('keterangan_revisi')
                                    ->label(fn ($record) => '⚠️ Catatan dari '.strtoupper($record->user->name ?? 'Unit/Division Head'))
                                    ->color('danger')
                                    ->weight('bold')
                                    ->columnSpan(1),

                                // Perbaikan pada View History Action
                                Action::make('viewHistory')
                                    ->label('Lihat riwayat perubahan '.$title)
                                    ->icon('heroicon-m-clock')
                                    ->color('danger')
                                    ->size('sm')
                                    ->modalSubmitAction(false)
                                    ->modalContent(function ($record) use ($revisionKey) {
                                        // Mengambil model ProgramKerja utama secara konsisten

                                        $programKerja = $record instanceof ProgramKerja
                                            ? $record
                                            : ($record->programKerja ?? ProgramKerja::find($record->id_program_kerja));

                                        if (! $programKerja) {
                                            return 'Data tidak ditemukan.';
                                        }

                                        // Filter logs berdasarkan 'section' di activity log properties
                                        $activities = $programKerja->activities()
                                            ->whereIn('event', ['updated', 'deleted', 'created'])
                                            ->latest()
                                            ->get()
                                            ->filter(function ($activity) use ($revisionKey) {
                                                // Memastikan property section sesuai dengan revisionKey
                                                return ($activity->properties['section'] ?? null) == $revisionKey;
                                            });

                                        return view('filament.components.history-table', [
                                            'activities' => $activities,
                                        ]);
                                    }),
                            ]),
                        ]),
                ]),

            // 2. MAIN CONTENT SECTION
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
        return $record->revisiProgramKerja->where('bagian_yang_perlu_direvisi', $sectionName)->where('status_revisi', 1)->isNotEmpty();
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
