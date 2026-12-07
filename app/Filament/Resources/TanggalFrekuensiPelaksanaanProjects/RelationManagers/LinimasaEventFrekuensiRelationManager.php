<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPersiapan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Hidden;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use App\Utils\Formater\EmployeeSelectWithUnitFilter;
use App\Utils\Event\EventDataSyncHelper;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Support\Carbon;

class LinimasaEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'linimasaProgramKerja';

    protected static ?string $pluralModelLabel = 'Linimasa event';

    protected static ?string $pluralLabel = 'Linimasa event';

    protected static ?string $title = 'Linimasa event';

    protected static ?string $label = 'Linimasa event';

    protected $listeners = [
        'linimasaUpdated' => '$refresh',
    ];

    public function isReadOnly(): bool
    {
        $employeeId = auth()->user()?->employee?->id;
        if (($employeeId && $employeeId == $this->ownerRecord->id_employee) || auth()->user()?->hasRole('SUPER_ADMIN')) {
            return false;
        }
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Select::make('input_phase')
                            ->label('Phase')
                            ->required()
                            ->options([
                                'Planning' => 'Planning',
                                'Preparation' => 'Preparation',
                                'Implementation and Monitoring' => 'Implementation and Monitoring',
                                'Reporting and Evaluation' => 'Reporting and Evaluation',
                            ]),
                        EmployeeSelectWithUnitFilter::make(
                            employeeFieldName: 'id_employee',
                            employeeLabel: 'PIC',
                            defaultToCurrentUser: true
                        ),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                DatePicker::make('rencana_mulai')
                    ->displayFormat('d M Y')
                    ->native(false),
                DatePicker::make('rencana_selesai')
                    ->displayFormat('d M Y')
                    ->native(false),
                Textarea::make('kegiatan')
                    ->rows(4),
                Textarea::make('output')
                    ->rows(4),
                Hidden::make('status'),
                Hidden::make('aktual_selesai'),
                FileUpload::make('url_file')
                    ->label('File')
                    ->directory('linimasa/persiapan')
                    ->belowContent('Maximum file size 12 MB dengan format PDF atau Gambar')
                    ->disk('public')
                    ->maxSize(12 * 1024)
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/jpg'])
                    ->validationMessages([
                        'max' => 'Ukuran file terlalu besar. Silakan unggah file yang lebih kecil dari 12MB.',
                        'mimetypes' => 'Hanya file PDF atau Gambar yang diperbolehkan.',

                    ])
                    ->live() // Memicu update setiap kali ada perubahan pada file
                    ->afterStateUpdated(function ($set, $state) {
                        // $state akan berisi data file jika ada, atau null jika file dihapus/kosong
                        if ($state) {
                            // Jika ada file yang diunggah
                            $set('aktual_selesai', now()->toDateString());
                            $set('status', 1);
                        } else {
                            // Jika file kosong / dihapus
                            $set('aktual_selesai', null);
                            $set('status', 0);
                        }
                    })
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('kegiatan')
            ->modifyQueryUsing(
                fn(Builder $query) => $query->with([
                    'aktivitasKunci.faseProgramKerja.faseAktifitas',
                    'employee',
                ])->orderByRaw("
            CASE input_phase
                WHEN 'Design' THEN 1
                WHEN 'Planning' THEN 2
                WHEN 'Preparation' THEN 3
                WHEN 'Implementation and Monitoring' THEN 4
                WHEN 'Reporting and Evaluation' THEN 5
                ELSE 6
            END
        ")
            )
            ->striped()
            ->columns([
                TextColumn::make('input_phase')
                    ->badge()
                    ->color(fn(?string $state): string => match ($state) {
                        'Design' => 'gray',
                        'Planning' => 'info',
                        'Preparation' => 'warning',
                        'Implementation and Monitoring' => 'primary',
                        'Reporting and Evaluation' => 'success',
                        default => 'gray',
                    })
                    ->wrap()
                    ->label('Fase'),

                TextColumn::make('kegiatan')
                    ->action(function ($record, $livewire) {
                        $url = static::resolveActivityRedirectUrl($record, $this->getOwnerRecord());
                        if ($url !== null) {
                            return $livewire->redirect($url, navigate: true);
                        }
                    })
                    ->color(fn($record) => static::resolveActivityRedirectUrl($record, $this->getOwnerRecord()) !== null ? 'info' : null)
                    // 1. Tambahkan Ikon untuk indikator visual bahwa ini adalah sebuah link/aksi
                    ->icon(fn($record) => static::resolveActivityRedirectUrl($record, $this->getOwnerRecord()) !== null ? 'heroicon-m-arrow-top-right-on-square' : null)
                    ->iconPosition('after')
                    // 2. Tambahkan class CSS untuk memberikan animasi transisi saat kursor diarahkan (hover)
                    ->extraAttributes(fn($record) => static::resolveActivityRedirectUrl($record, $this->getOwnerRecord()) !== null ? [
                        'style' => '
        cursor: pointer;
        text-decoration: none;
        transition: all 300ms ease-in-out;
    ',
                        'onmouseover' => "this.style.textDecoration='underline'; this.style.opacity='0.75';",
                        'onmouseout' => "this.style.textDecoration='none'; this.style.opacity='1';",
                        'title' => 'Klik untuk menuju halaman terkait',
                    ] : [])
                    ->wrap(),

                TextColumn::make('output')
                    ->multiLineFormat()
                    ->wrap(),

                TextColumn::make('rencana_mulai')
                    ->date('d M Y'),
                TextColumn::make('rencana_selesai')
                    ->date('d M Y')
                    ->color(function ($record) {
                        if ($record->status) {
                            return 'success';
                        }

                        $daysLeft = $this->getDaysLeftForRecord($record);

                        if ($daysLeft === null) {
                            return null;
                        }

                        if ($daysLeft < 0) {
                            return 'danger'; // Terlewat (Overdue) -> Merah
                        } elseif ($daysLeft <= 7) {
                            return 'warning'; // Mendekati deadline (H-7) -> Kuning/Warning
                        }

                        return null; // Masih lama -> Warna standar
                    })
                    ->icon(function ($record) {
                        $daysLeft = $this->getDaysLeftForRecord($record);

                        if ($daysLeft === null) {
                            return null;
                        }

                        if ($daysLeft < 0) {
                            return 'heroicon-m-x-circle'; // Ikon silang merah
                        } elseif ($daysLeft <= 7) {
                            return 'heroicon-m-exclamation-triangle'; // Ikon peringatan kuning
                        }

                        return null;
                    })
                    ->tooltip(function ($record) {
                        $daysLeft = $this->getDaysLeftForRecord($record);

                        if ($daysLeft === null) {
                            return null;
                        }

                        if ($daysLeft < 0) {
                            return "Terlambat " . abs($daysLeft) . " hari!";
                        } elseif ($daysLeft === 0) {
                            return "Batas waktu adalah hari ini!";
                        } elseif ($daysLeft <= 7) {
                            return "Tersisa {$daysLeft} hari lagi";
                        }

                        return null;
                    }),

                TextColumn::make('employee.nama')
                    ->label('PIC'),

                TextColumn::make('aktual_selesai')
                    ->date('d M Y'),

                IconColumn::make('status')->boolean(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'kegiatan',
                    'output',
                    'employee.nama',
                ],
            ))
            ->filters([
                //
            ])
            ->recordUrl(null)
            ->headerActions([
                Action::make('generate_pelaksanaan_tasks')
                    ->label('Generate Linimasa Default Fase Pelaksanaan')
                    ->icon('heroicon-m-clipboard-document-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Generate Linimasa Default Fase Pelaksanaan?')
                    ->modalDescription('Sistem akan mengecek dan membuat tugas default pelaksanaan (Output Kunci, Rundown, Absensi, Tujuan) yang belum ada. Tugas yang sudah ada atau sudah selesai TIDAK akan diubah.')
                    ->visible(fn() => blank($this->pageClass) || $this->pageClass === ViewPelaksanaan::class || $this->pageClass === ViewLpj::class)
                    ->action(function () {
                        $this->generateDefaultPelaksanaanLinimasa();
                    })
                    ->after(fn() => $this->dispatch('linimasaUpdated')),
                Action::make('restore_planning_tasks')
                    ->label('Generate Linimasa Default Fase Perencanaan')
                    ->icon('heroicon-m-arrow-path-rounded-square')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Generate Linimasa Default Fase Perencanaan yang Terhapus?')
                    ->modalDescription('Sistem akan mengecek dan membuat ulang tugas default fase perencanaan (Melengkapi data event, Panitia, Materi, SDM Non Panitia, Kebutuhan, Rundown, dsb) yang mungkin terhapus. Tugas yang masih ada datanya TIDAK akan diubah.')
                    ->visible(fn() => (blank($this->pageClass) || $this->pageClass === ViewTanggalFrekuensiPelaksanaanProject::class) && $this->getOwnerRecord()->linimasaProgramKerja()->exists())
                    ->action(function () {
                        $this->restorePlanningLinimasa();
                    })
                    ->after(fn() => $this->dispatch('linimasaUpdated')),
                Action::make('restore_additional_tasks')
                    ->label('Generate Linimasa Default Fase Persiapan')
                    ->icon('heroicon-m-arrow-path-rounded-square')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Generate Linimasa Default Fase Persiapan yang Terhapus?')
                    ->modalDescription('Sistem akan mengecek dan membuat ulang tugas default (Validasi Materi, Panitia, dsb) yang mungkin tidak sengaja terhapus. Tugas yang masih ada datanya TIDAK akan diubah.')
                    ->visible(fn() => (blank($this->pageClass) || $this->pageClass === ViewPersiapan::class) && $this->getOwnerRecord()->linimasaProgramKerja()->exists())
                    ->action(function () {
                        $this->restoreDefaultLinimasa();
                    })
                    ->after(fn() => $this->dispatch('linimasaUpdated')),
                Action::make('sync')
                    ->label('Tarik data linimasa event')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Tarik data linimasa event?')
                    ->hidden(fn() => (!blank($this->pageClass) && !in_array($this->pageClass, [ViewPersiapan::class, ViewTanggalFrekuensiPelaksanaanProject::class])) || $this->getOwnerRecord()->linimasaProgramKerja()->exists())
                    ->action(function () {
                        $this->syncLinimasa();
                    })
                    ->after(fn() => $this->dispatch('linimasaUpdated')),
                Action::make('sync_status_from_blueprint')
                    ->label('Sinkronkan Status dari Perencanaan')
                    ->icon('heroicon-m-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Sinkronkan Status Linimasa dari Perencanaan?')
                    ->modalDescription('Sistem akan menyamakan status selesai (ceklis hijau) dan tanggal aktual dari blueprint perencanaan induk ke frekuensi ini.')
                    ->visible(fn() => auth()->user()?->hasAnyRole(['SUPER_ADMIN', 'KEPALA_UNIT', 'PIC', 'PIC_EVENT']))
                    ->action(function () {
                        $this->syncStatusFromBlueprint();
                    })
                    ->after(fn() => $this->dispatch('linimasaUpdated')),
                CreateAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        if (!empty($data['url_file'])) {
                            $data['status'] = 1;
                            $data['aktual_selesai'] = $data['aktual_selesai'] ?? now()->toDateString();
                        }
                        return $data;
                    })
                    ->after(function (LinimasaEventFrekuensi $record) {
                        if ($record->id_employee) {
                            app(\App\Services\CreateUserForEmployee::class)->execute($record->id_employee, picLinimasa: true);
                        }
                        $this->dispatch('linimasaUpdated');
                    })
            ])
            ->recordActions([
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->url_file)
                    ->label('Lihat file')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->modalHeading('Preview Lampiran')
                    ->modalContent(fn($record): View => view('filament.components.attachment-preview', [
                        'url' => Storage::url($record->url_file),
                        'title' => $record->nama_kegiatan ?? 'Lampiran',
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_pdf')
                            ->label('Download File')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('primary')
                            ->action(function ($record) {
                                $disk = Storage::disk('public');

                                if (! $disk->exists($record->url_file)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()
                                    ->download($disk->path($record->url_file));
                            }),
                    ]),
                EditAction::make()
                    ->hidden(fn(LinimasaEventFrekuensi $record) => static::isLockedLinimasaTask($record))
                    ->before(function (LinimasaEventFrekuensi $record, EditAction $action) {
                        if ($record->kegiatan === TanggalFrekuensiPelaksanaanProject::EVENT_DATA_PLANNING_TASK) {
                            Notification::make()
                                ->title('Kegiatan ini tidak dapat diubah.')
                                ->danger()
                                ->send();

                            $action->cancel();
                        }
                    })
                    ->mutateDataUsing(function (array $data, LinimasaEventFrekuensi $record): array {
                        if (!empty($data['url_file'])) {
                            $data['status'] = 1;
                            $data['aktual_selesai'] = $data['aktual_selesai'] ?? now()->toDateString();
                        } elseif (empty($data['url_file']) && !empty($record->url_file)) {
                            $data['status'] = 0;
                            $data['aktual_selesai'] = null;
                        }
                        return $data;
                    })
                    ->after(function (LinimasaEventFrekuensi $record) {
                        if ($record->id_employee) {
                            app(\App\Services\CreateUserForEmployee::class)->execute($record->id_employee, picLinimasa: true);
                        }
                        $this->dispatch('linimasaUpdated');
                    }),
                DeleteAction::make()
                    ->hidden(fn(LinimasaEventFrekuensi $record) => static::isLockedLinimasaTask($record))
                    ->before(function (LinimasaEventFrekuensi $record, DeleteAction $action) {
                        if ($record->kegiatan === TanggalFrekuensiPelaksanaanProject::EVENT_DATA_PLANNING_TASK) {
                            Notification::make()
                                ->title('Kegiatan ini tidak dapat dihapus.')
                                ->danger()
                                ->send();

                            $action->cancel();
                        }
                    })
                    ->after(fn() => $this->dispatch('linimasaUpdated'))
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $deletableRecords = $records->reject(fn($record) => static::isLockedLinimasaTask($record));
                            if ($deletableRecords->count() < $records->count()) {
                                Notification::make()
                                    ->title('Beberapa kegiatan terkunci tidak dapat dihapus.')
                                    ->warning()
                                    ->send();
                            }
                            $deletableRecords->each->delete();
                        })
                        ->after(fn() => $this->dispatch('linimasaUpdated'))
                ]),
            ]);
    }

    protected function syncLinimasa()
    {
        // Inisiasi Variabel Dasar
        $record = $this->ownerRecord;
        $tanggalId = $record->id;
        $employeeId = auth()->user()?->employee?->id
            ?? $record->id_employee
            ?? $record->tanggalPelaksanaanKegiatan?->id_employee;

        // Pastikan employee tersedia untuk menghindari error 500
        if (!$employeeId) {
            Notification::make()
                ->title('Gagal: Data Employee tidak ditemukan')
                ->danger()
                ->send();
            return;
        }

        app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

        // Sync Data Tambahan
        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;

        $minTanggal = $tanggalMulai ? Carbon::parse($tanggalMulai)->subMonth() : null;
        $maxTanggal = $tanggalSelesai ? Carbon::parse($tanggalSelesai)->subWeek() : null;

        $additionalTasks = $this->getDefaultAdditionalTasks($tanggalId);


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
            $linimasa['rencana_mulai'] = $minTanggal;
            $linimasa['rencana_selesai'] = $maxTanggal;
            $linimasa['id_employee'] = $employeeId;
            $this->ownerRecord->linimasaProgramKerja()->create($linimasa);
        }

        $this->syncStatusFromBlueprint(showNotification: false);

        // Pastikan task default fase pelaksanaan juga tersedia
        EventDataSyncHelper::seedPelaksanaanTasks($record, $employeeId);

        Notification::make()
            ->title('Penarikan data berhasil')
            ->success()
            ->send();
    }

    protected static function isLockedLinimasaTask(LinimasaEventFrekuensi $record): bool
    {
        return in_array($record->kegiatan, [
            'Update Output Kunci',
            TanggalFrekuensiPelaksanaanProject::EVENT_DATA_PLANNING_TASK,
        ], true);
    }

    protected function restorePlanningLinimasa(): void
    {
        $record = $this->ownerRecord;
        $tanggalId = $record->id;
        $employeeId = auth()->user()?->employee?->id
            ?? $record->id_employee
            ?? $record->tanggalPelaksanaanKegiatan?->id_employee;

        if (! $employeeId) {
            Notification::make()
                ->title('Gagal: Data Employee tidak ditemukan')
                ->danger()
                ->send();
            return;
        }

        app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

        $targetStart = Carbon::parse($record->tanggal_mulai ?? now());
        $targetEnd = Carbon::parse($record->tanggal_selesai ?? $record->tanggal_mulai ?? now());
        $minTanggal = $targetStart->copy()->subMonth();
        $maxTanggal = $targetEnd->copy()->subWeek();
        if ($maxTanggal->lt($minTanggal)) {
            $maxTanggal = $targetStart->copy()->subWeek();
        }

        $planningTasks = $this->getDefaultPlanningTasks($tanggalId, $record->id_tanggal_pelaksanaan_kegiatan);

        $existingTaskNames = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $tanggalId)
            ->pluck('kegiatan')
            ->toArray();

        $existingAktivitasIds = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $tanggalId)
            ->whereNotNull('id_aktivitas_kunci')
            ->pluck('id_aktivitas_kunci')
            ->toArray();

        $restoredCount = 0;

        foreach ($planningTasks as $task) {
            if (! in_array($task['kegiatan'], $existingTaskNames, true)) {
                LinimasaEventFrekuensi::create([
                    'kegiatan' => $task['kegiatan'],
                    'id_tgl_frekuensi' => $tanggalId,
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $minTanggal,
                    'rencana_selesai' => $maxTanggal,
                    'output' => $task['output'],
                    'status' => 0,
                    'input_phase' => 'Planning',
                    'slug' => $task['slug'],
                ]);

                $existingTaskNames[] = $task['kegiatan'];
                $restoredCount++;
            }
        }

        if ($record->id_tanggal_pelaksanaan_kegiatan) {
            $parentPlanningList = LinimasaProgramKerja::query()
                ->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)
                ->where('input_phase', 'Planning')
                ->get();

            foreach ($parentPlanningList as $linimasa) {
                $isAlreadyExists = $linimasa->id_aktivitas_kunci
                    ? in_array($linimasa->id_aktivitas_kunci, $existingAktivitasIds)
                    : in_array($linimasa->kegiatan, $existingTaskNames, true);

                if (! $isAlreadyExists) {
                    $data = $linimasa->toArray();
                    unset($data['id'], $data['id_tanggal_pelaksanaan_kegiatan'], $data['created_at'], $data['updated_at']);
                    $data['id_tgl_frekuensi'] = $tanggalId;
                    $data['rencana_mulai'] = $minTanggal;
                    $data['rencana_selesai'] = $maxTanggal;
                    $data['id_employee'] = $employeeId;
                    $data['slug'] = EventDataSyncHelper::normalizeSlugForFrequency(
                        $linimasa->kegiatan,
                        'Planning',
                        $linimasa->slug,
                        $record
                    );

                    LinimasaEventFrekuensi::create($data);
                    if ($linimasa->id_aktivitas_kunci) {
                        $existingAktivitasIds[] = $linimasa->id_aktivitas_kunci;
                    }
                    $existingTaskNames[] = $linimasa->kegiatan;
                    $restoredCount++;
                }
            }
        }

        $syncedPlanning = $record->syncAllPlanningTasksFromCurrentData();

        if ($restoredCount > 0 || $syncedPlanning > 0) {
            $messages = [];
            if ($restoredCount > 0) {
                $messages[] = "memulihkan {$restoredCount} linimasa default perencanaan";
            }
            if ($syncedPlanning > 0) {
                $messages[] = "menyelaraskan {$syncedPlanning} status tugas perencanaan";
            }
            Notification::make()
                ->title('Berhasil ' . implode(' dan ', $messages) . '.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Semua linimasa default perencanaan masih ada dan status sudah sesuai. Tidak ada data yang diubah.')
                ->info()
                ->send();
        }
    }

    protected function getDefaultPlanningTasks(int $tanggalId, ?int $parentEventId = null): array
    {
        $parentSlugPrefix = $parentEventId ? (string) $parentEventId : (string) $tanggalId;

        return [
            [
                'kegiatan' => TanggalFrekuensiPelaksanaanProject::EVENT_DATA_PLANNING_TASK,
                'output' => 'Data event lengkap',
                'slug' => "{$tanggalId}/edit",
            ],
            [
                'kegiatan' => 'Sinkronisasi budget event',
                'output' => 'Budget event tersinkronisasi',
                'slug' => "{$parentSlugPrefix}?relation=budget",
            ],
            [
                'kegiatan' => 'Membuat tujuan event',
                'output' => 'Tujuan event',
                'slug' => "{$parentSlugPrefix}/edit/tujuan",
            ],
            [
                'kegiatan' => 'Membuat daftar materi event',
                'output' => 'Daftar materi event',
                'slug' => "{$tanggalId}/edit/materi",
            ],
            [
                'kegiatan' => 'Membuat daftar panitia',
                'output' => 'Daftar panitia event',
                'slug' => "{$tanggalId}/edit/panitia",
            ],
            [
                'kegiatan' => 'Membuat daftar kebutuhan',
                'output' => 'Daftar kebutuhan event',
                'slug' => "{$tanggalId}/edit/kebutuhan",
            ],
            [
                'kegiatan' => 'Membuat daftar rundown',
                'output' => 'Daftar rundown event',
                'slug' => "{$tanggalId}/edit/rundown",
            ],
            [
                'kegiatan' => 'Membuat daftar SDM non panitia',
                'output' => 'Daftar SDM non panitia event',
                'slug' => "{$tanggalId}/edit/sdm",
            ],
        ];
    }

    protected function restoreDefaultLinimasa()
    {
        $record = $this->ownerRecord;
        $tanggalId = $record->id;
        $employeeId = auth()->user()?->employee?->id
            ?? $record->id_employee
            ?? $record->tanggalPelaksanaanKegiatan?->id_employee;

        if (!$employeeId) {
            Notification::make()
                ->title('Gagal: Data Employee tidak ditemukan')
                ->danger()
                ->send();
            return;
        }

        app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

        $additionalTasks = $this->getDefaultAdditionalTasks($tanggalId);

        // Ambil semua kegiatan yang SUDAH ADA untuk event ini DALAM 1 QUERY
        $existingTaskNames = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $tanggalId)
            ->whereIn('kegiatan', array_column($additionalTasks, 'kegiatan'))
            ->pluck('kegiatan')
            ->toArray();

        // Sync Data Tambahan
        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;

        // Parsing tanggal hanya SATU KALI di luar loop
        $minTanggal = Carbon::parse($tanggalMulai)->subMonth();
        $maxTanggal = Carbon::parse($tanggalSelesai)->subWeeks();

        $restoredCount = 0;

        // 4. Proses Pengecekan & Pemulihan
        foreach ($additionalTasks as $task) {
            // Cek menggunakan PHP In-Array (Mencegah query database berulang)
            if (! in_array($task['kegiatan'], $existingTaskNames)) {
                LinimasaEventFrekuensi::create([
                    'kegiatan' => $task['kegiatan'],
                    'id_tgl_frekuensi' => $tanggalId,
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $minTanggal,
                    'rencana_selesai' => $maxTanggal,
                    'output' => $task['output'],
                    'status' => 0,
                    'input_phase' => $task['input_phase'],
                    'slug' => $task['slug']
                ]);

                $restoredCount++;
            }
        }

        // Cek & memulihkan kegiatan dari Aktivitas Kunci / Linimasa Event Blueprint (Fase Preparation)
        $linimasaParentList = LinimasaProgramKerja::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)
            ->where('input_phase', 'Preparation')
            ->get();

        $existingAktivitasIds = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $tanggalId)
            ->whereNotNull('id_aktivitas_kunci')
            ->pluck('id_aktivitas_kunci')
            ->toArray();

        $existingKegiatanAll = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $tanggalId)
            ->pluck('kegiatan')
            ->toArray();

        foreach ($linimasaParentList as $linimasa) {
            $isAlreadyExists = $linimasa->id_aktivitas_kunci
                ? in_array($linimasa->id_aktivitas_kunci, $existingAktivitasIds)
                : in_array($linimasa->kegiatan, $existingKegiatanAll);

            if (! $isAlreadyExists) {
                $data = $linimasa->toArray();
                unset($data['id'], $data['id_tanggal_pelaksanaan_kegiatan'], $data['created_at'], $data['updated_at']);
                $data['id_tgl_frekuensi'] = $tanggalId;
                $data['rencana_mulai'] = $minTanggal;
                $data['rencana_selesai'] = $maxTanggal;
                $data['id_employee'] = $employeeId;

                LinimasaEventFrekuensi::create($data);
                if ($linimasa->id_aktivitas_kunci) {
                    $existingAktivitasIds[] = $linimasa->id_aktivitas_kunci;
                }
                $existingKegiatanAll[] = $linimasa->kegiatan;
                $restoredCount++;
            }
        }

        // FALLBACK: Cek langsung ke Master AktivitasKunci (Fase Preparation) jika terhapus dari parent blueprint
        $programKerjaId = $record->tanggalPelaksanaanKegiatan?->id_program_kerja;
        if ($programKerjaId) {
            $aktivitasKunciList = \App\Models\AktivitasKunci::query()
                ->join('fase_program_kerja', 'aktivitas_kunci.id_fase_program_kerja', '=', 'fase_program_kerja.id')
                ->join('fase_aktifitas', 'fase_program_kerja.id_fase_aktifitas', '=', 'fase_aktifitas.id')
                ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
                ->where('fase_aktifitas.fase', 'Preparation')
                ->select('aktivitas_kunci.*')
                ->get();

            foreach ($aktivitasKunciList as $aktivitas) {
                if (! in_array($aktivitas->id, $existingAktivitasIds)) {
                    LinimasaEventFrekuensi::create([
                        'id_tgl_frekuensi' => $tanggalId,
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => $minTanggal,
                        'rencana_selesai' => $maxTanggal,
                        'id_employee' => $employeeId,
                        'status' => 0,
                        'input_phase' => 'Preparation'
                    ]);
                    $existingAktivitasIds[] = $aktivitas->id;
                    $restoredCount++;
                }
            }
        }

        // 5. Otomatis selaraskan status tugas perencanaan/desain dari induk
        $syncedBlueprint = $this->syncStatusFromBlueprint(showNotification: false);

        // 6. Beri Notifikasi yang Jelas
        if ($restoredCount > 0 || $syncedBlueprint > 0) {
            $messages = [];
            if ($restoredCount > 0) {
                $messages[] = "memulihkan {$restoredCount} linimasa default";
            }
            if ($syncedBlueprint > 0) {
                $messages[] = "menyelaraskan {$syncedBlueprint} status tugas perencanaan";
            }
            Notification::make()
                ->title('Berhasil ' . implode(' dan ', $messages) . '.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Semua linimasa default masih ada dan status sudah sesuai. Tidak ada data yang diubah.')
                ->info()
                ->send();
        }
    }

    protected function getDefaultAdditionalTasks(int $tanggalId): array
    {
        return [
            [
                'kegiatan' => 'Membuat rincian daftar peserta',
                'output' => 'Daftar peserta event',
                'input_phase' => 'Preparation',
                'slug' => "{$tanggalId}/persiapan?relation=peserta",
            ],
            [
                'kegiatan' => 'Validasi daftar panitia',
                'output' => 'Daftar panitia event',
                'input_phase' => 'Preparation',
                'slug' => "{$tanggalId}/persiapan?relation=panitia",
            ],
            [
                'kegiatan' => 'Validasi daftar materi event',
                'output' => 'Materi event',
                'input_phase' => 'Preparation',
                'slug' => "{$tanggalId}/persiapan?relation=materi",
            ],
            [
                'kegiatan' => 'Validasi daftar SDM non panitia',
                'output' => 'Daftar SDM non panitia event',
                'input_phase' => 'Preparation',
                'slug' => "{$tanggalId}/persiapan?relation=sdm",
            ],
            [
                'kegiatan' => 'Validasi daftar kebutuhan',
                'output' => 'Daftar kebutuhan event',
                'input_phase' => 'Preparation',
                'slug' => "{$tanggalId}/persiapan?relation=kebutuhan",
            ],
            [
                'kegiatan' => 'Validasi daftar rundown',
                'output' => 'Daftar rundown event',
                'input_phase' => 'Preparation',
                'slug' => "{$tanggalId}/persiapan?relation=rundown",
            ],
        ];
    }

    public function getDefaultPelaksanaanTasks(int $tanggalId, ?TanggalFrekuensiPelaksanaanProject $record = null): array
    {
        return EventDataSyncHelper::getDefaultPelaksanaanTasks($tanggalId, $record);
    }

    public function generateDefaultPelaksanaanLinimasa(): int
    {
        $record = $this->getOwnerRecord();
        $employeeId = auth()->user()?->employee?->id ?? $record->id_employee;

        if (!$employeeId) {
            Notification::make()
                ->title('Gagal: Data Employee tidak ditemukan')
                ->danger()
                ->send();
            return 0;
        }

        if (auth()->user()?->employee?->id) {
            app(\App\Services\CreateUserForEmployee::class)->execute(auth()->user()->employee->id, picLinimasa: true);
        }

        $createdCount = EventDataSyncHelper::seedPelaksanaanTasks($record, $employeeId);

        if ($createdCount > 0) {
            Notification::make()
                ->title("Berhasil meng-generate {$createdCount} linimasa default pelaksanaan.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Semua linimasa default pelaksanaan sudah ada.')
                ->info()
                ->send();
        }

        return $createdCount;
    }

    private function getDaysLeftForRecord($record): ?int
    {
        if ($record->status || !$record->rencana_selesai) {
            return null;
        }

        if (isset($record->_daysLeft)) {
            return $record->_daysLeft;
        }

        $deadline = Carbon::parse($record->rencana_selesai)->endOfDay();

        return $record->_daysLeft = (int) Carbon::now()->diffInDays($deadline, false);
    }

    public static function resolveActivityRedirectUrl(LinimasaEventFrekuensi $record, ?TanggalFrekuensiPelaksanaanProject $owner = null): ?string
    {
        $owner ??= $record->tanggalFrekuensi;
        if (! $owner) {
            return null;
        }

        if ($record->input_phase === 'Planning') {
            $isPlanEditable = ($owner->status_perencanaan === null || $owner->status_perencanaan === StatusPerencanaan::REJECTED)
                && (auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) ?? false);

            $frequencyPlanningRoutes = [
                TanggalFrekuensiPelaksanaanProject::EVENT_DATA_PLANNING_TASK => ['route' => 'edit', 'tab' => 'Event'],
                'Membuat daftar panitia' => ['route' => 'editPanitia', 'tab' => 'Daftar Panitia'],
                'Membuat daftar materi event' => ['route' => 'editDaftarMateri', 'tab' => 'Daftar Materi'],
                'Membuat daftar SDM non panitia' => ['route' => 'editSdmNonPanitia', 'tab' => 'Daftar SDM Non Panitia'],
                'Membuat daftar kebutuhan' => ['route' => 'editDaftarKebutuhan', 'tab' => 'Daftar Kebutuhan'],
                'Membuat daftar rundown' => ['route' => 'editRundown', 'tab' => 'Rundown event'],
            ];

            if (array_key_exists($record->kegiatan ?? '', $frequencyPlanningRoutes)) {
                $target = $frequencyPlanningRoutes[$record->kegiatan];

                return $isPlanEditable
                    ? TanggalFrekuensiPelaksanaanProjectResource::getUrl($target['route'], ['record' => $owner->id])
                    : TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $owner->id]) . '?tab=' . urlencode($target['tab']);
            }

            if ($owner->id_tanggal_pelaksanaan_kegiatan) {
                if ($record->kegiatan === 'Membuat tujuan event') {
                    return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $owner->id_tanggal_pelaksanaan_kegiatan]) . '?tab=' . urlencode('Tujuan Event');
                }
                if ($record->kegiatan === 'Sinkronisasi budget event') {
                    return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $owner->id_tanggal_pelaksanaan_kegiatan]) . '?relation=budget';
                }

                return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $owner->id_tanggal_pelaksanaan_kegiatan]);
            }

            return null;
        }

        if (! $record->slug) {
            return null;
        }

        if ((str_contains($record->slug, 'edit/tujuan') || str_contains($record->slug, 'relation=budget')) && $owner->id_tanggal_pelaksanaan_kegiatan) {
            return str_contains($record->slug, 'relation=budget')
                ? TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $owner->id_tanggal_pelaksanaan_kegiatan]) . '?relation=budget'
                : TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $owner->id_tanggal_pelaksanaan_kegiatan]) . '?tab=' . urlencode('Tujuan Event');
        }

        $normalized = EventDataSyncHelper::normalizeSlugForFrequency(
            $record->kegiatan,
            $record->input_phase,
            $record->slug,
            $owner
        );

        if ($normalized === null) {
            return null;
        }

        return rtrim(TanggalFrekuensiPelaksanaanProjectResource::getUrl('index'), '/') . '/' . ltrim($normalized, '/');
    }

    protected function syncStatusFromBlueprint(bool $showNotification = true): int
    {
        $frekuensi = $this->getOwnerRecord();
        $parent = $frekuensi->tanggalPelaksanaanKegiatan;

        if (!$parent) {
            if ($showNotification) {
                Notification::make()
                    ->title('Event induk tidak ditemukan')
                    ->danger()
                    ->send();
            }
            return 0;
        }

        $syncedCount = 0;
        $parentTasks = $parent->linimasaProgramKerja()
            ->where(function ($q) {
                $q->where('status', 1)
                    ->orWhereNotNull('aktual_selesai');
            })
            ->get();

        $tanggalMulai = $frekuensi->tanggal_mulai;
        $tanggalSelesai = $frekuensi->tanggal_selesai;

        foreach ($parentTasks as $pTask) {
            $query = $frekuensi->linimasaProgramKerja();
            if ($pTask->id_aktivitas_kunci) {
                $match = $query->where('id_aktivitas_kunci', $pTask->id_aktivitas_kunci)->first();
            } else {
                $match = $query->where('kegiatan', $pTask->kegiatan)->first();
            }

            if ($match) {
                $updates = [];
                if ($match->status != 1 || empty($match->aktual_selesai)) {
                    $updates['status'] = 1;
                    $updates['aktual_selesai'] = $pTask->aktual_selesai ?? now()->toDateString();
                }
                $normalizedSlug = EventDataSyncHelper::normalizeSlugForFrequency(
                    $match->kegiatan,
                    $match->input_phase,
                    $match->slug,
                    $frekuensi
                );
                if ($match->slug !== $normalizedSlug) {
                    $updates['slug'] = $normalizedSlug;
                }
                if (! empty($updates)) {
                    $match->updateQuietly($updates);
                    $syncedCount++;
                }
            } else {
                // Buat tugas yang belum ada di frekuensi jika di induk sudah selesai
                LinimasaEventFrekuensi::create([
                    'id_tgl_frekuensi' => $frekuensi->id,
                    'id_aktivitas_kunci' => $pTask->id_aktivitas_kunci,
                    'id_employee' => $pTask->id_employee ?? auth()->user()?->employee?->id ?? $frekuensi->id_employee,
                    'kegiatan' => $pTask->kegiatan,
                    'output' => $pTask->output,
                    'rencana_mulai' => $pTask->rencana_mulai ?? $tanggalMulai,
                    'rencana_selesai' => $pTask->rencana_selesai ?? $tanggalSelesai,
                    'aktual_selesai' => $pTask->aktual_selesai ?? now()->toDateString(),
                    'url_file' => $pTask->url_file,
                    'status' => 1,
                    'input_phase' => $pTask->input_phase ?? 'Planning',
                    'slug' => EventDataSyncHelper::normalizeSlugForFrequency(
                        $pTask->kegiatan,
                        $pTask->input_phase ?? 'Planning',
                        $pTask->slug,
                        $frekuensi
                    ),
                ]);
                $syncedCount++;
            }
        }

        $syncedCount += $frekuensi->syncAllPlanningTasksFromCurrentData();

        if ($showNotification) {
            if ($syncedCount > 0) {
                Notification::make()
                    ->title("Berhasil menyinkronkan {$syncedCount} status tugas dari perencanaan.")
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Seluruh status tugas perencanaan di frekuensi ini sudah sesuai dengan induk.')
                    ->info()
                    ->send();
            }
        }

        return $syncedCount;
    }
}
