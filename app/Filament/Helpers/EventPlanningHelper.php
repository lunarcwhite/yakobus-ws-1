<?php

namespace App\Filament\Helpers;

use App\Enums\FasePerencanaan;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\ScheduleConflict\EventFrekuensiConflictChecker;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Enums\StatusFrekuensi;
use Illuminate\Support\Arr;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use Illuminate\Support\Carbon;

class EventPlanningHelper
{
    /**
     * Resolve the TanggalPelaksanaanKegiatan (blueprint) from any supported record.
     * For TanggalFrekuensiPelaksanaanProject, we route through the parent blueprint.
     */
    private static function resolveBlueprint(Model $record): TanggalPelaksanaanKegiatan
    {
        if ($record instanceof TanggalFrekuensiPelaksanaanProject) {
            return $record->tanggalPelaksanaanKegiatan;
        }

        return $record;
    }

    /**
     * Build the catatan (notes) action for any planning phase.
     * Works for both TanggalPelaksanaanKegiatan and TanggalFrekuensiPelaksanaanProject.
     */
    public static function catatanAction(string $name, FasePerencanaan $fase, string $modalHeading): Action
    {
        return Action::make($name)
            ->fillForm(fn(Model $record): array => [
                'catatanEvent' => self::resolveBlueprint($record)->catatanEvent()
                    ->where('fase_perencanaan', $fase)
                    ->where('created_by', auth()->user()->id)
                    ->get()
                    ->map(fn($item) => [
                        'catatan' => $item->catatan,
                        'created_by' => $item->created_by,
                        'fase_perencanaan' => $item->fase_perencanaan
                    ])
                    ->toArray(),
            ])
            ->color('gray')
            ->label('Tambah atau lihat catatan')
            ->icon('heroicon-m-pencil-square')
            ->button()
            ->requiresConfirmation()
            ->modalWidth('4xl')
            ->schema([
                RepeatableEntry::make('createdCatatan')
                    ->label('Catatan yang dibuat')
                    ->getStateUsing(
                        fn(Model $record): array =>
                        self::resolveBlueprint($record)->catatanEvent()
                            ->where('fase_perencanaan', $fase)
                            ->get()
                            ->map(fn($item) => [
                                'catatan' => $item->catatan,
                                'created_by' => $item->user?->name ?? 'User Tidak Ditemukan',
                                'created_at' => $item->created_at,
                            ])
                            ->toArray()
                    )
                    ->table([
                        TableColumn::make('Catatan'),
                        TableColumn::make('Dibuat oleh'),
                        TableColumn::make('Dibuat tanggal')
                    ])
                    ->schema([
                        TextEntry::make('catatan')
                            ->label('Catatan event')
                            ->multiLineFormat(),
                        TextEntry::make('created_by'),
                        TextEntry::make('created_at')
                    ]),
                Repeater::make('catatanEvent')
                    ->reorderable(false)
                    ->hiddenLabel()
                    ->collapsible()
                    ->collapsed()
                    ->addActionLabel('Tambah Catatan')
                    ->live(true)
                    ->itemLabel(function (array $state): string {
                        $catatan = 'Catatan event';
                        if (! empty($state['catatan'])) {
                            $catatan = $state['catatan'];
                        }

                        return $catatan;
                    })
                    ->schema([
                        Hidden::make('created_by')
                            ->default(function () {
                                return auth()->user()->id;
                            }),
                        Hidden::make('fase_perencanaan')
                            ->default(function () use ($fase) {
                                return $fase;
                            }),
                        Textarea::make('catatan')
                            ->label('Catatan event')
                            ->rows(3)
                            ->required(),
                    ]),
            ])
            ->modalHeading($modalHeading)
            ->action(function (array $data, Model $record) use ($fase): void {
                $blueprint = self::resolveBlueprint($record);

                if (! empty($data['catatanEvent'])) {
                    // 1. Hapus catatan lama agar tidak duplikat
                    $blueprint->catatanEvent()
                        ->where('fase_perencanaan', $fase)
                        ->where('created_by', auth()->user()->id)
                        ->delete();

                    // 2. Simpan ulang semua catatan dari repeater
                    $blueprint->catatanEvent()->createMany($data['catatanEvent']);
                } else {
                    // Jika user menghapus semua repeater, hapus juga di database
                    $blueprint->catatanEvent()
                        ->where('fase_perencanaan', $fase)
                        ->where('created_by', auth()->user()->id)
                        ->delete();
                }
                Notification::make()
                    ->title('Catatan berhasil diperbarui')
                    ->success()
                    ->send();
            })
            ->closeModalByClickingAway(false);
    }

    /**
     * Check if the current user (PIC) can edit – used only for TanggalPelaksanaanKegiatan.
     */
    public static function canEdit(TanggalPelaksanaanKegiatan $record): bool
    {
        // 1. Cek Role: Jika bukan PIC, langsung sembunyikan (return false)
        if (! auth()->user()->hasRole('PIC')) {
            return false;
        }

        // 2. Cek apakah relasi approvalProposal sudah ada di database
        $hasProposal = $record->approvalProposal()->exists();

        // Jika belum ada proposal sama sekali (null), tampilkan tombol
        if (! $hasProposal) {
            return true;
        }

        // 3. Jika proposal sudah ada, cek langsung ke database apakah statusnya Reject
        return $record->approvalProposal()
            ->whereIn('status_approved', StatusApprovalProposal::rejected())
            ->exists();
    }

    /**
     * Count unread notes for any supported record type.
     * For TanggalFrekuensiPelaksanaanProject, reads from the parent blueprint.
     */
    public static function getUnreadNotesCount(Model $record, FasePerencanaan $fase): int
    {
        return self::resolveBlueprint($record)->catatanEvent()
            ->where('fase_perencanaan', $fase)
            ->whereNot('created_by', auth()->user()->id)
            ->count();
    }

    /**
     * Build the empty state footer action (add/view data button).
     */
    public static function emptyStateFooterAction(string $name, array $statusData, string $url): Action
    {
        return Action::make($name)
            ->visible(function (Model $record) {
                if ($record instanceof TanggalFrekuensiPelaksanaanProject) {
                    return auth()->user()->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) &&
                        ($record->status_perencanaan === null || $record->status_perencanaan === StatusPerencanaan::REJECTED);
                }
                return auth()->user()->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']);
            })
            ->label('Tambah Data')
            ->url($url)
            ->color($statusData['color'])
            ->icon('heroicon-m-plus');
    }

    /**
     * Build the edit action – for blueprint only (uses canEdit).
     */
    public static function editAction(string $name, string $label, string $url): Action
    {
        return Action::make($name)
            ->hidden(fn() => auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))
            ->visible(fn(TanggalPelaksanaanKegiatan $record) => self::canEdit($record))
            ->label($label)
            ->icon('heroicon-m-pencil-square')
            ->url($url);
    }

    /**
     * Copy data from TanggalPelaksanaanKegiatan to its first TanggalFrekuensiPelaksanaanProject.
     */
    public static function copyDataToFirstFrekuensi(TanggalPelaksanaanKegiatan $event): void
    {
        $firstFrekuensi = $event->tanggalFrekuensiPelaksanaanProject()->orderBy('id')->first();
        if (!$firstFrekuensi) {
            return;
        }

        $relationsConfig = [
            'daftarMateri' => [
                'materi',
                'deskripsi',
            ],
            'panitiaEvent' => [
                'fields' => ['id_peran_panitia', 'tugas'],
                'children' => [
                    'aktorPanitiaProgramKerja' => ['id_employee'],
                ],
            ],
            'kebutuhanEvent' => [
                'fields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
                'children' => [
                    'rincianKebutuhanEvent' => ['item_kebutuhan', 'jumlah', 'durasi'],
                ],
            ],
            'rundownTanggal' => [
                'fields' => ['tanggal', 'keterangan'],
                'children' => [
                    'rundownEvent' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
                ],
            ],
            'daftarSdmNonPanitia' => [
                'fields' => ['peran', 'tugas', 'id_program_kerja'],
                'children' => [
                    'aktorSdmBukanPanitia' => ['nama'],
                ],
            ],
            'linimasaProgramKerja' => [
                'id_aktivitas_kunci',
                'id_employee',
                'rencana_mulai',
                'rencana_selesai',
                'kegiatan',
                'output',
                'aktual_selesai',
                'url_file',
                'status',
                'input_phase',
                'slug',
            ],
        ];

        $foreignKeyMappings = [
            'id_daftar_materi' => 'daftarMateri'
        ];

        DB::transaction(function () use ($event, $firstFrekuensi, $relationsConfig, $foreignKeyMappings) {
            $firstFrekuensi->update([
                'id_employee' => $event->id_employee ?? null,
                'lokasi_kegiatan' => $event->lokasi_kegiatan ?? null,
                'nama_sub_kegiatan' => $event->nama_sub_kegiatan ?? null,
                'status_perencanaan' => StatusPerencanaan::APPROVED
            ]);
            $idMapping = [];

            foreach ($relationsConfig as $relation => $config) {
                if ($event->{$relation}->isEmpty()) {
                    continue;
                }

                // Hapus data lama di frekuensi pertama jika ada
                $firstFrekuensi->{$relation}()->delete();

                $isNested = isset($config['fields']) || isset($config['children']);

                if (!$isNested) {
                    $fields = $config;
                    foreach ($event->{$relation} as $item) {
                        $dataInsert = collect($item->toArray())->only($fields)->toArray();

                        foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                            if (array_key_exists($fkCol, $dataInsert) && $dataInsert[$fkCol] !== null) {
                                $oldId = $dataInsert[$fkCol];
                                $dataInsert[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                            }
                        }

                        $newChild = $firstFrekuensi->{$relation}()->create($dataInsert);
                        $idMapping[$relation][$item->id] = $newChild->id;
                    }
                } else {
                    $fields = $config['fields'] ?? [];
                    $children = $config['children'] ?? [];

                    foreach ($event->{$relation} as $item) {
                        $parentData = collect($item->toArray())->only($fields)->toArray();

                        foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                            if (array_key_exists($fkCol, $parentData) && $parentData[$fkCol] !== null) {
                                $oldId = $parentData[$fkCol];
                                $parentData[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                            }
                        }

                        $parent = $firstFrekuensi->{$relation}()->create($parentData);
                        $idMapping[$relation][$item->id] = $parent->id;

                        foreach ($children as $childRelation => $childFields) {
                            if (!$item->{$childRelation} || $item->{$childRelation}->isEmpty()) {
                                continue;
                            }

                            foreach ($item->{$childRelation} as $childItem) {
                                $childData = collect($childItem->toArray())->only($childFields)->toArray();

                                foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                                    if (array_key_exists($fkCol, $childData) && $childData[$fkCol] !== null) {
                                        $oldId = $childData[$fkCol];
                                        $childData[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                                    }
                                }

                                $newNestedChild = $parent->{$childRelation}()->create($childData);
                                $idMapping[$childRelation][$childItem->id] = $newNestedChild->id;
                            }
                        }
                    }
                }
            }

            self::copyPlanningToPreparation($firstFrekuensi);
        });
    }

    /**
     * Check if budget change exceeds 20%
     */
    public static function checkBudgetRule(TanggalPelaksanaanKegiatan $event): array
    {
        $message = 'Tidak ada perubahan';
        if (!$event->anggaranProgramKerja()->exists()) {
            $message = 'Event tidak memiliki budget';
        } else {
            $currentBudget = $event->anggaranProgramKerja()->sum('total_budget_line');
            $originalBudget = $event->updateAnggaranProgramKerja()->sum('total_budget_line');

            if ($originalBudget > 0) {
                $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                if ($persentase > 20) {
                    return [
                        'status' => false,
                        'message' => 'Perubahan budget melebihi batas maksimal (20%)',
                        'color' => 'danger',
                        'icon' => 'heroicon-m-exclamation-triangle'
                    ];
                }
            }
        }

        return [
            'status' => true,
            'message' => $message,
            'color' => 'success',
            'icon' => 'heroicon-m-check-circle'
        ];
    }

    /**
     * Cek konflik jadwal event berdasarkan tanggal frekuensi aktual.
     * Return null jika tidak ada konflik, atau HTML string jika ada.
     */
    public static function checkScheduleConflict(TanggalPelaksanaanKegiatan $event): ?string
    {
        return app(EventFrekuensiConflictChecker::class)->check($event);
    }

    /**
     * Cek konflik jadwal dari form state (saat edit, sebelum simpan).
     */
    public static function checkScheduleConflictFromFormState(array $formState, TanggalPelaksanaanKegiatan $record): ?string
    {
        return app(EventFrekuensiConflictChecker::class)->checkFromFormState($formState, $record);
    }

    /**
     * Return badge info untuk kolom tabel.
     */
    public static function getScheduleConflictBadge(TanggalPelaksanaanKegiatan $event): array
    {
        $conflict = self::checkScheduleConflict($event);
        if ($conflict) {
            return [
                'status' => false,
                'message' => 'Ada konflik jadwal',
                'color' => 'warning',
                'icon' => 'heroicon-m-exclamation-triangle',
            ];
        }

        return [
            'status' => true,
            'message' => 'Jadwal aman',
            'color' => 'success',
            'icon' => 'heroicon-m-check-circle',
        ];
    }

    public static function jadwalBentrokTab(): Tab
    {
        return Tab::make('Jadwal Bentrok')
            ->badge(function ($record) {
                // Determine if $record is TanggalPelaksanaanKegiatan or TanggalFrekuensiPelaksanaanProject
                $event = $record instanceof TanggalFrekuensiPelaksanaanProject
                    ? $record->tanggalPelaksanaanKegiatan
                    : $record;

                if (!$event) return null;

                $conflicts = app(EventFrekuensiConflictChecker::class)->checkDetailed($event);
                return count($conflicts) > 0 ? count($conflicts) : null;
            })
            ->badgeColor('warning')
            ->icon('heroicon-m-exclamation-triangle')
            ->schema([
                Tabs::make('bentrok_categories_tabs')
                    ->tabs(function ($record) {
                        $event = $record instanceof TanggalFrekuensiPelaksanaanProject
                            ? $record->tanggalPelaksanaanKegiatan
                            : $record;

                        $conflicts = $event ? app(EventFrekuensiConflictChecker::class)->checkDetailed($event) : [];
                        $grouped = collect($conflicts)->groupBy('kategori');

                        return [
                            Tab::make('Event')
                                ->badge($grouped->get('event')?->count() ?: null)
                                ->schema([
                                    Section::make('Bentrok dengan Event Lain')
                                        ->description('Daftar event lain yang memiliki jadwal beririsan.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_event_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('event')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('event'))
                                                ->placeholder('Tidak ada bentrok kategori Event.')
                                        ])
                                ]),
                            Tab::make('Aktivitas')
                                ->badge($grouped->get('activity')?->count() ?: null)
                                ->schema([
                                    Section::make('Bentrok dengan Aktivitas')
                                        ->description('Daftar aktivitas unit yang memiliki jadwal beririsan.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_activity_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('activity')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('activity'))
                                                ->placeholder('Tidak ada bentrok kategori Aktivitas.')
                                        ])
                                ]),
                            Tab::make('Hari Libur')
                                ->badge($grouped->get('holiday')?->count() ?: null)
                                ->schema([
                                    Section::make('Bentrok dengan Hari Libur')
                                        ->description('Jadwal beririsan dengan hari libur nasional atau kalender sekolah.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_holiday_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('holiday')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('holiday'))
                                                ->placeholder('Tidak ada bentrok kategori Hari Libur.')
                                        ])
                                ]),
                            Tab::make('Hari Pondasi')
                                ->badge($grouped->get('foundation')?->count() ?: null)
                                ->schema([
                                    Section::make('Bentrok dengan Hari Pondasi')
                                        ->description('Jadwal beririsan dengan agenda penting Yayasan/Pondasi.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_foundation_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('foundation')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('foundation'))
                                                ->placeholder('Tidak ada bentrok kategori Hari Pondasi.')
                                        ])
                                ]),
                            Tab::make('Jam Sekolah')
                                ->badge($grouped->get('school_hours')?->count() ?: null)
                                ->schema([
                                    Section::make('Bentrok dengan Jam Sekolah')
                                        ->description('Jadwal beririsan dengan jam belajar mengajar aktif siswa.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_school_hours_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('school_hours')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('school_hours'))
                                                ->placeholder('Tidak ada bentrok kategori Jam Sekolah.')
                                        ])
                                ]),
                        ];
                    })
                    ->columnSpanFull()
            ]);
    }

    private static function getBentrokSchema(string $kategori): array
    {
        if (in_array($kategori, ['holiday', 'foundation'])) {
            return [
                Grid::make(2)->schema([
                    TextEntry::make('event_name')
                        ->label($kategori === 'holiday' ? 'Nama Hari Libur' : 'Nama Agenda Pondasi')
                        ->weight('bold')
                        ->color('danger')
                        ->columnSpan(1),
                    TextEntry::make('tanggal')
                        ->label('Tanggal Pelaksanaan')
                        ->icon('heroicon-o-calendar')
                        ->html()
                        ->columnSpan(1),
                ])
            ];
        }

        if ($kategori === 'school_hours') {
            return [
                Grid::make(2)->schema([
                    TextEntry::make('event_name')
                        ->label('Keterangan')
                        ->weight('bold')
                        ->color('warning')
                        ->columnSpan(1),
                    TextEntry::make('tanggal')
                        ->label('Waktu Bentrok KBM Aktif')
                        ->icon('heroicon-o-clock')
                        ->html()
                        ->columnSpan(1),
                ])
            ];
        }

        // Default or for event & activity
        return [
            Grid::make(3)->schema([
                TextEntry::make('project_name')
                    ->label($kategori === 'activity' ? 'Kategori' : 'Program Kerja')
                    ->weight('bold')
                    ->columnSpan(1),
                TextEntry::make('event_name')
                    ->label($kategori === 'activity' ? 'Nama Aktivitas' : 'Nama Event')
                    ->weight('bold')
                    ->color('warning')
                    ->columnSpan(1),
                TextEntry::make('unit')
                    ->label('Unit / Bagian')
                    ->columnSpan(1),
            ]),
            Grid::make(4)->schema([
                TextEntry::make('tanggal')
                    ->label('Tanggal Pelaksanaan')
                    ->icon('heroicon-o-calendar')
                    ->html()
                    ->columnSpan(2),
                TextEntry::make('jam_mulai')
                    ->label('Jam Mulai')
                    ->icon('heroicon-o-clock')
                    ->visible(fn() => $kategori === 'event')
                    ->columnSpan(1),
                TextEntry::make('jam_selesai')
                    ->label('Jam Selesai')
                    ->icon('heroicon-o-clock')
                    ->visible(fn() => $kategori === 'event')
                    ->columnSpan(1),
            ]),
            Grid::make(3)->schema([
                TextEntry::make('pic')
                    ->label('PIC')
                    ->icon('heroicon-o-user')
                    ->visible(fn() => $kategori === 'event'),
                TextEntry::make('clash_count')
                    ->label('Jumlah Bentrok')
                    ->formatStateUsing(fn($state) => "{$state}x bentrok pada frekuensi ini")
                    ->color('danger'),
                TextEntry::make('peserta')
                    ->label('Peserta Bentrok')
                    ->icon('heroicon-o-users')
                    ->color('danger'),
            ]),
        ];
    }

    public static function copyPesertaToDateFrekuensi(TanggalPelaksanaanKegiatan $event): void
    {
        // Ambil peserta, tapi buang attribute yang tidak boleh di-copy (id, foreign key parent, timestamps)
        // Sesuaikan 'tanggal_pelaksanaan_id' dengan nama foreign key Anda yang sebenarnya
        $pesertas = $event->sasaranPeserta->map(function ($peserta) {
            return Arr::except($peserta->toArray(), ['id', 'id_tgl_event', 'created_at', 'updated_at']);
        })->toArray();

        // Jika tidak ada peserta, tidak perlu menjalankan transaksi
        if (empty($pesertas)) {
            return;
        }

        DB::transaction(function () use ($event, $pesertas) {
            $isPeriodic = in_array($event->frekuensi, [
                StatusFrekuensi::Bulanan,
                StatusFrekuensi::Bulan2,
                StatusFrekuensi::Kuartal,
            ]);

            if ($isPeriodic) {
                // Gunakan orderBy('id') agar urutan konsisten
                $fullFrekuensiDate = $event->tanggalFrekuensiPelaksanaanProject()->orderBy('id')->get();

                foreach ($fullFrekuensiDate as $index => $singleDate) {
                    $singleDate->update([
                        'id_employee' => $event->id_employee
                    ]);

                    if ($index === 0) {
                        // Logika untuk Frekuensi Pertama: Selalu Reset & Timpa (Sync)
                        $singleDate->sasaranPeserta()->delete();
                        $singleDate->sasaranPeserta()->createMany($pesertas);
                    } else {
                        // Logika untuk Frekuensi Berikutnya: Insert hanya jika kosong
                        if (!$singleDate->sasaranPeserta()->exists()) {
                            $singleDate->sasaranPeserta()->createMany($pesertas);
                        }
                    }
                }
            } else {
                $firstFrekuensi = $event->tanggalFrekuensiPelaksanaanProject()
                    ->orderBy('id')
                    ->first();

                $firstFrekuensi->update([
                    'id_employee' => $event->id_employee
                ]);

                if ($firstFrekuensi) {
                    $firstFrekuensi->sasaranPeserta()->delete();
                    $firstFrekuensi->sasaranPeserta()->createMany($pesertas);
                }
            }
        });
    }

    /**
     * Copy data from Planning to Preparation phase for a specific frequency record.
     */
    public static function copyPlanningToPreparation(TanggalFrekuensiPelaksanaanProject $record): void
    {
        $planningRelations = [
            'panitiaEvent' => [
                'target' => 'panitiaEventPersiapan',
                'fields' => ['id_peran_panitia', 'tugas'],
                'children' => [
                    'aktorPanitiaProgramKerja' => [
                        'target' => 'aktorPanitiaPersiapan',
                        'fields' => ['id_employee'],
                    ],
                ],
            ],
            'daftarMateri' => [
                'target' => 'daftarMateriPersiapan',
                'fields' => ['materi', 'deskripsi'],
            ],
            'daftarSdmNonPanitia' => [
                'target' => 'daftarSdmPersiapan',
                'fields' => ['peran', 'tugas'],
                'children' => [
                    'aktorSdmBukanPanitia' => [
                        'target' => 'aktorSdmPersiapan',
                        'fields' => ['nama'],
                    ],
                ],
            ],
            'kebutuhanEvent' => [
                'target' => 'kebutuhanEventPersiapan',
                'fields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
                'children' => [
                    'rincianKebutuhanEvent' => [
                        'target' => 'rincianKebutuhanEventPersiapan',
                        'fields' => ['item_kebutuhan', 'jumlah', 'durasi'],
                    ],
                ],
            ],
            'rundownTanggal' => [
                'target' => 'rundownPersiapan',
                'fields' => ['tanggal', 'keterangan'],
                'children' => [
                    'rundownEvent' => [
                        'target' => 'rundownEventPersiapan',
                        'fields' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi']
                    ],
                ],
            ],
        ];

        DB::transaction(function () use ($record, $planningRelations) {
            foreach ($planningRelations as $sourceRel => $config) {
                $targetRel = $config['target'];

                // Hapus data lama di persiapan
                // Gunakan query builder delete untuk efisiensi jika tidak ada model events yang perlu di-trigger
                $record->{$targetRel}()->delete();

                foreach ($record->{$sourceRel} as $sourceItem) {
                    $data = collect($sourceItem->toArray())->only($config['fields'])->toArray();
                    $data['id_original'] = $sourceItem->id;

                    $targetItem = $record->{$targetRel}()->create($data);

                    if (isset($config['children'])) {
                        foreach ($config['children'] as $childSourceRel => $childConfig) {
                            $childTargetRel = $childConfig['target'];
                            $childFields = $childConfig['fields'];

                            foreach ($sourceItem->{$childSourceRel} as $childSourceItem) {
                                $childData = collect($childSourceItem->toArray())->only($childFields)->toArray();
                                $targetItem->{$childTargetRel}()->create($childData);
                            }
                        }
                    }
                }
            }

            // Sync linimasa preparation
            $tanggalId = $record->id;
            $employeeId = $record->id_employee;

            if ($employeeId) {
                app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

                $tanggalMulai = $record->tanggal_mulai;
                $tanggalSelesai = $record->tanggal_selesai;

                $minTanggal = Carbon::parse($tanggalMulai)->subMonth();
                $maxTanggal = Carbon::parse($tanggalSelesai)->subWeek();

                $additionalTasks = [
                    [
                        'kegiatan' => 'Membuat rincian daftar peserta',
                        'output' => 'Daftar peserta event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=peserta"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar panitia',
                        'output' => 'Daftar panitia event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=panitia"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar materi event',
                        'output' => 'Materi event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=materi"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar SDM non panitia',
                        'output' => 'Daftar SDM non panitia event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=sdm"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar kebutuhan',
                        'output' => 'Daftar kebutuhan event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=kebutuhan"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar rundown',
                        'output' => 'Daftar rundown event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=rundown"
                    ],
                ];

                foreach ($additionalTasks as $task) {
                    LinimasaEventFrekuensi::updateOrCreate(
                        [
                            'kegiatan' => $task['kegiatan'],
                            'id_tgl_frekuensi' => $tanggalId,
                        ],
                        [
                            'id_aktivitas_kunci' => null,
                            'id_employee' => $employeeId,
                            'rencana_mulai' => $minTanggal,
                            'rencana_selesai' => $maxTanggal,
                            'output' => $task['output'],
                            'status' => 0,
                            'input_phase' => $task['input_phase'],
                            'slug' => $task['slug']
                        ]
                    );
                }

                // Sync data dari Aktivitas Kunci (Bawaan Asli)
                $linimasaList = LinimasaProgramKerja::query()
                    ->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)
                    ->where('input_phase', 'Preparation')
                    ->get()
                    ->toArray();

                foreach ($linimasaList as $linimasa) {
                    LinimasaEventFrekuensi::updateOrCreate(
                        [
                            'kegiatan' => $linimasa['kegiatan'],
                            'id_tgl_frekuensi' => $tanggalId,
                        ],
                        [
                            'id_aktivitas_kunci' => $linimasa['id_aktivitas_kunci'] ?? null,
                            'id_employee' => $employeeId,
                            'rencana_mulai' => $minTanggal,
                            'rencana_selesai' => $maxTanggal,
                            'output' => $linimasa['output'] ?? null,
                            'status' => 0,
                            'input_phase' => 'Preparation',
                            'slug' => $linimasa['slug'] ?? null
                        ]
                    );
                }
            }
        });
    }
}
