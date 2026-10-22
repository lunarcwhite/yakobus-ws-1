<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Filament\Tables\HeaderActionGroup;
use App\Models\AktivitasKunci;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\QuartalDate;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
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
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Utils\Formater\EmployeeSelectWithUnitFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class LinimasaProgramKerjaRelationManager extends RelationManager
{
    protected static string $relationship = 'linimasaProgramKerja';

    protected static ?string $pluralModelLabel = 'Linimasa event';

    protected static ?string $pluralLabel = 'Linimasa event';

    protected static ?string $title = 'Linimasa event';

    protected static ?string $label = 'Linimasa event';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if ($ownerRecord->programKerja?->isManajemenProject() || (auth()->check() && auth()->user()->hasRole('MANAJEMEN'))) {
            return false;
        }

        return true;
    }

    protected $listeners = [
        'proposalCreated' => '$refresh',
    ];

    protected ?bool $ownerHasBudget = null;

    protected function hasBudget(): bool
    {
        if ($this->ownerHasBudget !== null) {
            return $this->ownerHasBudget;
        }

        if ($this->ownerRecord->relationLoaded('anggaranProgramKerja')) {
            return $this->ownerHasBudget = $this->ownerRecord->anggaranProgramKerja->isNotEmpty();
        }

        return $this->ownerHasBudget = $this->ownerRecord->anggaranProgramKerja()->exists();
    }

    private function getDaysLeft(LinimasaProgramKerja $record): ?int
    {
        if ($record->status || !$record->rencana_selesai) {
            return null;
        }

        if (isset($record->_daysLeft)) {
            return $record->_daysLeft;
        }

        $deadline = Carbon::parse($record->rencana_selesai)->endOfDay();
        return $record->_daysLeft = (int) now()->diffInDays($deadline, false);
    }

    public function isReadOnly(): bool
    {
        if (!auth()->user()->hasRole('PIC')) {
            return true;
        }
        // 1. Tarik relasi proposal ke dalam variabel agar lebih mudah dicek
        $proposal = $this->ownerRecord->approvalProposal;

        // 2. Jika proposal belum dibuat sama sekali, form BISA DIEDIT
        if (!$proposal) {
            return false;
        }

        // 3. Jika proposal ADA, cek apakah statusnya termasuk dalam daftar REJECT
        $isRejected = $proposal->status_approved?->isRejected() ?? false;

        // 4. Jika Direject -> kembalikan false (bisa diedit). 
        //    Jika status lain (Pending/Approved) -> kembalikan true (Read Only).
        return !$isRejected;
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
                    ->directory('linimasa/perencanaan')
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
            FIELD(input_phase, 
                'Design', 
                'Planning', 
                'Preparation', 
                'Implementation and Monitoring', 
                'Reporting and Evaluation'
            )
        ")
            )
            ->striped()
            ->columns([
                TextColumn::make('input_phase')
                    ->wrap()
                    ->label('Fase'),

                TextColumn::make('kegiatan')
                    ->action(function ($record, $livewire) {
                        if ($record->slug) {
                            $url = url('/admin/tanggal-pelaksanaan-kegiatans/' . $record->slug);

                            if (str_contains($record->slug, 'relation=')) {
                                // Menggunakan SPA redirect Livewire (memunculkan progress bar di atas halaman)
                                return $livewire->redirect($url, navigate: true);
                            }

                            return redirect($url);
                        }
                    })
                    ->color(fn($record) => $record->slug ? 'info' : null)
                    // 1. Tambahkan Ikon untuk indikator visual bahwa ini adalah sebuah link/aksi
                    ->icon(fn($record) => $record->slug ? 'heroicon-m-arrow-top-right-on-square' : null)
                    ->iconPosition('after')
                    // 2. Tambahkan class CSS untuk memberikan animasi transisi saat kursor diarahkan (hover)
                    ->extraAttributes(fn($record) => $record->slug ? [
                        'style' => '
        cursor: pointer;
        text-decoration: none;
        transition: all 300ms ease-in-out;
    ',
                        'onmouseover' => "this.style.textDecoration='underline'; this.style.opacity='0.75';",
                        'onmouseout' => "this.style.textDecoration='none'; this.style.opacity='1';",
                        'title' => 'Klik untuk menuju halaman terkait',
                    ] : [])
                    ->wrap()
                    ->multiLineFormat(),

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

                        $daysLeft = $this->getDaysLeft($record);
                        if ($daysLeft === null) {
                            return null;
                        }

                        if ($daysLeft < 0) {
                            return 'danger';
                        } elseif ($daysLeft <= 7) {
                            return 'warning';
                        }

                        return null;
                    })
                    ->icon(function ($record) {
                        $daysLeft = $this->getDaysLeft($record);
                        if ($daysLeft === null) {
                            return null;
                        }

                        if ($daysLeft < 0) {
                            return 'heroicon-m-x-circle';
                        } elseif ($daysLeft <= 7) {
                            return 'heroicon-m-exclamation-triangle';
                        }

                        return null;
                    })
                    ->tooltip(function ($record) {
                        $daysLeft = $this->getDaysLeft($record);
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
            ->filters([
                //
            ])
            ->recordUrl(null)
            ->headerActions([
                HeaderActionGroup::make('Pemeliharaan', [
                    Action::make('restore_additional_tasks')
                        ->visible(function () {
                            return $this->ownerRecord->linimasaProgramKerja()->exists() && auth()->user()->hasRole('PIC');
                        })
                        ->hidden(function () {
                            $proposal = $this->ownerRecord->approvalProposal;
                            return $proposal && !$proposal->status_approved?->isRejected();
                        })
                        ->label('Pulihkan Linimasa Default')
                        ->icon('heroicon-m-arrow-path-rounded-square')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading('Pulihkan Linimasa yang Terhapus?')
                        ->modalDescription('Sistem akan mengecek dan membuat ulang tugas default (Tujuan, Materi, Panitia, dsb) yang mungkin tidak sengaja terhapus. Tugas yang masih ada datanya TIDAK akan diubah.')
                        ->action(function () {
                            $this->restoreDefaultLinimasa();
                        })
                        ->after(function () {
                            $this->dispatch('linimasaUpdated');
                        }),
                    Action::make('sync')
                        ->label('Tarik data linimasa event')
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->modalHeading('Tarik Data Linimasa Event Project?')
                        ->hidden(function () {
                            $idEvent = $this->ownerRecord->id;

                            return LinimasaProgramKerja::whereNotNull('id_aktivitas_kunci')
                                ->where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                ->exists();
                        })
                        ->schema([
                            EmployeeSelectWithUnitFilter::make(
                                employeeFieldName: 'id_employee',
                                employeeLabel: 'PIC Linimasa Default',
                                employeeRequired: true
                            ),
                            Toggle::make('make_pic_event')
                                ->label('Jadikan PIC Event & Isi PIC di Linimasa Event')
                                ->default(true),
                        ])
                        ->action(function (array $data) {
                            $this->syncLinimasa($data['id_employee'], $data['make_pic_event']);
                        }),
                ]),
                CreateAction::make()
                    ->label('Tambah linimasa')
                    ->mutateDataUsing(function (array $data): array {
                        if (!empty($data['url_file'])) {
                            $data['status'] = 1;
                            $data['aktual_selesai'] = $data['aktual_selesai'] ?? now()->toDateString();
                        }
                        return $data;
                    })
                    ->after(function (LinimasaProgramKerja $record) {
                        if ($record->id_employee) {
                            app(\App\Services\CreateUserForEmployee::class)->execute($record->id_employee, picLinimasa: true);
                        }
                        $this->dispatch('linimasaUpdated');
                    })
                // AssociateAction::make(),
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
                            ->icon('heroicon-o-arrow-down-tray') // Swapped to the standard heroicon v2 download icon
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->url_file);

                                if (!file_exists($path)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()
                                    ->download($path);
                            }),
                    ]),
                EditAction::make()
                    ->hidden(function (LinimasaProgramKerja $record) {
                        if ($record->kegiatan === 'Melengkapi data event (lokasi, output kunci, dll)') {
                            return true;
                        }

                        if ($record->kegiatan === 'Sinkronisasi budget event') {
                            return $this->hasBudget();
                        }

                        return false;
                    })
                    ->before(function (LinimasaProgramKerja $record, EditAction $action) {
                        if ($record->kegiatan === 'Melengkapi data event (lokasi, output kunci, dll)') {
                            Notification::make()
                                ->title('Kegiatan ini tidak dapat diubah.')
                                ->danger()
                                ->send();

                            $action->cancel();
                        }

                        if ($record->kegiatan === 'Sinkronisasi budget event' && $this->hasBudget()) {
                            Notification::make()
                                ->title('Kegiatan Sinkronisasi budget event tidak dapat diubah karena sudah memiliki data Budget.')
                                ->danger()
                                ->send();

                            $action->cancel();
                        }
                    })
                    ->mutateDataUsing(function (array $data, LinimasaProgramKerja $record): array {
                        if (!empty($data['url_file'])) {
                            $data['status'] = 1;
                            $data['aktual_selesai'] = $data['aktual_selesai'] ?? now()->toDateString();
                        } elseif (empty($data['url_file']) && !empty($record->url_file)) {
                            $data['status'] = 0;
                            $data['aktual_selesai'] = null;
                        }
                        return $data;
                    })
                    ->after(function (LinimasaProgramKerja $record) {
                        if ($record->id_employee) {
                            app(\App\Services\CreateUserForEmployee::class)->execute($record->id_employee, picLinimasa: true);
                        }
                        $this->dispatch('linimasaUpdated');
                    }),
                DeleteAction::make()
                    ->hidden(function (LinimasaProgramKerja $record) {
                        if ($record->kegiatan === 'Melengkapi data event (lokasi, output kunci, dll)') {
                            return true;
                        }

                        if ($record->kegiatan === 'Sinkronisasi budget event') {
                            return $this->hasBudget();
                        }

                        return false;
                    })
                    ->before(function (LinimasaProgramKerja $record, DeleteAction $action) {
                        if ($record->kegiatan === 'Melengkapi data event (lokasi, output kunci, dll)') {
                            Notification::make()
                                ->title('Kegiatan ini tidak dapat dihapus.')
                                ->danger()
                                ->send();

                            $action->cancel();
                        }

                        if ($record->kegiatan === 'Sinkronisasi budget event' && $this->hasBudget()) {
                            Notification::make()
                                ->title('Kegiatan Sinkronisasi budget event tidak dapat dihapus karena sudah memiliki data Budget.')
                                ->danger()
                                ->send();

                            $action->cancel();
                        }
                    })
                    ->after(function () {
                        $this->dispatch('linimasaUpdated');
                    })

                // DissociateAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records, DeleteBulkAction $action) {
                            $hasHasBudget = $this->hasBudget();

                            $deletableRecords = $records->reject(function (LinimasaProgramKerja $record) use ($hasHasBudget) {
                                if ($record->kegiatan === 'Melengkapi data event (lokasi, output kunci, dll)') {
                                    return true;
                                }

                                if ($record->kegiatan === 'Sinkronisasi budget event' && $hasHasBudget) {
                                    return true;
                                }

                                return false;
                            });

                            if ($deletableRecords->count() < $records->count()) {
                                Notification::make()
                                    ->title('Beberapa kegiatan terkunci tidak dapat dihapus.')
                                    ->warning()
                                    ->send();
                            }

                            $deletableRecords->each->delete();
                        })
                        ->after(function () {
                            $this->dispatch('linimasaUpdated');
                        })
                ]),
            ]);
    }

    protected function syncLinimasa(int $employeeId, bool $makePicEvent = false)
    {
        app(\App\Services\SyncLinimasa::class)->execute($this->ownerRecord, $employeeId, $makePicEvent);
    }

    protected function restoreDefaultLinimasa()
    {
        // 1. Inisiasi Variabel Dasar
        $record = $this->ownerRecord;
        $tanggalId = $record->id;
        $employeeId = auth()->user()?->employee?->id;

        if (!$employeeId) {
            Notification::make()
                ->title('Gagal: Data Employee tidak ditemukan')
                ->danger()
                ->send();
            return;
        }

        app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

        // 2. Setup Rentang Waktu
        $tanggalMulaiEvent = $record->tanggal_mulai_kegiatan;
        $quartalDate = QuartalDate::where('tanggal_mulai', '<=', $tanggalMulaiEvent)
            ->where('tanggal_selesai', '>=', $tanggalMulaiEvent)
            ->first() ?? QuartalDate::first();

        // 3. Daftar Task Default
        $additionalTasks = [
            ['kegiatan' => 'Melengkapi data event (lokasi, output kunci, dll)', 'output' => 'Data event lengkap', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit"],
            ['kegiatan' => 'Sinkronisasi budget event', 'output' => 'Budget event tersinkronisasi', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}?relation=budget"],
            ['kegiatan' => 'Membuat tujuan event', 'output' => 'Tujuan event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/tujuan"],
            ['kegiatan' => 'Membuat daftar materi event', 'output' => 'Daftar materi event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/materi"],
            ['kegiatan' => 'Membuat daftar panitia', 'output' => 'Daftar panitia event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/panitia"],
            ['kegiatan' => 'Membuat daftar kebutuhan', 'output' => 'Daftar kebutuhan event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/kebutuhan"],
            ['kegiatan' => 'Membuat daftar rundown', 'output' => 'Daftar rundown event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/rundown"],
            ['kegiatan' => 'Membuat daftar SDM non panitia', 'output' => 'Daftar SDM non panitia event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/sdmNonPanitia"],
        ];

        // OPTIMASI 1: Ambil semua kegiatan yang SUDAH ADA untuk event ini DALAM 1 QUERY
        $existingTaskNames = LinimasaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $tanggalId)
            ->whereIn('kegiatan', array_column($additionalTasks, 'kegiatan'))
            ->pluck('kegiatan')
            ->toArray();

        // OPTIMASI 2: Parsing tanggal hanya SATU KALI di luar loop
        $planningMinTanggal = $quartalDate ? Carbon::parse($quartalDate->tanggal_mulai)->subMonth() : now();
        $planningMaxTanggal = $quartalDate ? Carbon::parse($quartalDate->tanggal_mulai)->subWeeks(2) : now();
        $defaultTanggal = now();

        $restoredCount = 0;

        // 4. Proses Pengecekan & Pemulihan
        foreach ($additionalTasks as $task) {

            // Cek menggunakan PHP In-Array (Mencegah query database berulang)
            if (!in_array($task['kegiatan'], $existingTaskNames)) {

                // Tentukan tanggal berdasarkan fase
                $isPlanning = $task['input_phase'] === 'Planning' && $quartalDate;
                $minTanggal = $isPlanning ? $planningMinTanggal : $defaultTanggal;
                $maxTanggal = $isPlanning ? $planningMaxTanggal : $defaultTanggal;

                // Cek apakah tugas ini sudah selesai berdasarkan data fisik event atau status approval proposal
                $isCompleted = false;
                try {
                    if ($task['kegiatan'] === 'Melengkapi data event (lokasi, output kunci, dll)') {
                        $isCompleted = !empty($record->lokasi_kegiatan) || $record->kegiatanOutputKunci()->exists();
                    } elseif ($task['kegiatan'] === 'Sinkronisasi budget event') {
                        $isCompleted = true;
                    } elseif ($task['kegiatan'] === 'Membuat tujuan event') {
                        $isCompleted = \Illuminate\Support\Facades\Schema::hasTable('tujuan_events') && $record->tujuanEvent()->exists();
                    } elseif ($task['kegiatan'] === 'Membuat daftar materi event') {
                        $isCompleted = \Illuminate\Support\Facades\Schema::hasTable('daftar_materis') && $record->daftarMateri()->exists();
                    } elseif ($task['kegiatan'] === 'Membuat daftar panitia') {
                        $isCompleted = \Illuminate\Support\Facades\Schema::hasTable('panitia_program_kerjas') && $record->panitiaEvent()->exists();
                    } elseif ($task['kegiatan'] === 'Membuat daftar kebutuhan') {
                        $isCompleted = \Illuminate\Support\Facades\Schema::hasTable('kebutuhan_events') && $record->kebutuhanEvent()->exists();
                    } elseif ($task['kegiatan'] === 'Membuat daftar rundown') {
                        $isCompleted = \Illuminate\Support\Facades\Schema::hasTable('rundown_tanggals') && $record->rundownTanggal()->exists();
                    } elseif ($task['kegiatan'] === 'Membuat daftar SDM non panitia') {
                        $isCompleted = \Illuminate\Support\Facades\Schema::hasTable('daftar_sdm_bukan_panitias') && $record->daftarSdmNonPanitia()->exists();
                    }

                    if (\Illuminate\Support\Facades\Schema::hasTable('approval_proposal') && $record->approvalProposal?->status === 'disetujui') {
                        $isCompleted = true;
                    }
                } catch (\Throwable $e) {
                    // Fallback aman jika tabel stub belum dimigrasikan pada environment tertentu
                }

                LinimasaProgramKerja::create([
                    'kegiatan' => $task['kegiatan'],
                    'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $minTanggal,
                    'rencana_selesai' => $maxTanggal,
                    'output' => $task['output'],
                    'slug' => $task['slug'] ?? null,
                    'status' => $isCompleted ? 1 : 0,
                    'aktual_selesai' => $isCompleted ? now()->toDateString() : null,
                    'input_phase' => $task['input_phase']
                ]);

                $restoredCount++;
            }
        }

        // 5. Beri Notifikasi yang Jelas
        if ($restoredCount > 0) {
            Notification::make()
                ->title("Berhasil memulihkan {$restoredCount} linimasa default.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Semua linimasa default masih ada. Tidak ada data yang diubah.')
                ->info()
                ->send();
        }

        // 6. Jalankan pemulihan data aktivitas kunci (jika ada yang terhapus)
        app(\App\Services\SyncLinimasa::class)->execute($record, $employeeId, false);

        // 7. Jika event memiliki child frekuensi, selaraskan status tugas perencanaan/desain yang berstatus selesai ke frekuensi
        if ($record->hasFrekuensi()) {
            $parentCompletedTasks = $record->linimasaProgramKerja()
                ->where('status', 1)
                ->whereIn('input_phase', ['Planning', 'Design'])
                ->get();

            if ($parentCompletedTasks->isNotEmpty()) {
                foreach ($record->tanggalFrekuensiPelaksanaanProject as $frekuensi) {
                    foreach ($parentCompletedTasks as $pTask) {
                        $query = $frekuensi->linimasaProgramKerja();
                        if ($pTask->id_aktivitas_kunci) {
                            $match = $query->where('id_aktivitas_kunci', $pTask->id_aktivitas_kunci)->first();
                        } else {
                            $match = $query->where('kegiatan', $pTask->kegiatan)->first();
                        }

                        if ($match) {
                            if ($match->status != 1 || empty($match->aktual_selesai)) {
                                $match->updateQuietly([
                                    'status' => 1,
                                    'aktual_selesai' => $pTask->aktual_selesai ?? now()->toDateString(),
                                ]);
                            }
                        } else {
                            LinimasaEventFrekuensi::create([
                                'id_tgl_frekuensi' => $frekuensi->id,
                                'id_aktivitas_kunci' => $pTask->id_aktivitas_kunci,
                                'id_employee' => $pTask->id_employee ?? $employeeId ?? $frekuensi->id_employee,
                                'kegiatan' => $pTask->kegiatan,
                                'output' => $pTask->output,
                                'rencana_mulai' => $pTask->rencana_mulai ?? $frekuensi->tanggal_mulai,
                                'rencana_selesai' => $pTask->rencana_selesai ?? $frekuensi->tanggal_selesai,
                                'aktual_selesai' => $pTask->aktual_selesai ?? now()->toDateString(),
                                'url_file' => $pTask->url_file,
                                'status' => 1,
                                'input_phase' => $pTask->input_phase ?? 'Planning',
                                'slug' => $pTask->slug,
                            ]);
                        }
                    }
                }
            }
        }
    }
}
