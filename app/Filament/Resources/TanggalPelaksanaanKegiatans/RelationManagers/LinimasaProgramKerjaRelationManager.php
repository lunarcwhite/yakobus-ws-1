<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Models\AktivitasKunci;
use App\Models\LinimasaProgramKerja;
use App\Models\QuartalDate;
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
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Support\Carbon;

class LinimasaProgramKerjaRelationManager extends RelationManager
{
    protected static string $relationship = 'linimasaProgramKerja';

    protected static ?string $pluralModelLabel = 'Linimasa event';

    protected static ?string $pluralLabel = 'Linimasa event';

    protected static ?string $title = 'Linimasa event';

    protected static ?string $label = 'Linimasa event';

    protected $listeners = [
        'proposalCreated' => 'isReadOnly',
    ];

    public function isReadOnly(): bool
    {
        if (!auth()->user()->hasRole('PIC')) {
            return true;
        }
        // 1. Tarik relasi proposal ke dalam variabel agar lebih mudah dicek
        $proposal = $this->ownerRecord->approvalProposal;

        // 2. Jika proposal belum dibuat sama sekali, form BISA DIEDIT
        if (! $proposal) {
            return false;
        }

        // 3. Jika proposal ADA, cek apakah statusnya termasuk dalam daftar REJECT
        $isRejected = $proposal->status_approved?->isRejected() ?? false;

        // 4. Jika Direject -> kembalikan false (bisa diedit). 
        //    Jika status lain (Pending/Approved) -> kembalikan true (Read Only).
        return ! $isRejected;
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
                        Select::make('id_employee')
                            ->label('PIC')
                            ->relationship('employee', 'nama')
                            ->preload()
                            ->searchable(),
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
                    ->belowContent('Maximum file size 12 MB dengan format PDF')
                    ->disk('public')
                    ->maxSize(12 * 1024)
                    ->acceptedFileTypes(['application/pdf'])
                    ->validationMessages([
                        'max' => 'Ukuran file terlalu besar. Silakan unggah file yang lebih kecil dari 12MB.',
                        'mimetypes' => 'Hanya file PDF yang diperbolehkan.',

                    ])
                    ->live() // Memicu update setiap kali ada perubahan pada file
                    ->afterStateUpdated(function ($set, $state) {
                        // $state akan berisi data file jika ada, atau null jika file dihapus/kosong
                        if ($state) {
                            // Jika ada file yang diunggah
                            $set('aktual_selesai', now());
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
                    ->wrap(),

                TextColumn::make('output')
                    ->multiLineFormat()
                    ->wrap(),

                TextColumn::make('rencana_mulai')
                    ->date('d M Y'),
                TextColumn::make('rencana_selesai')
                    ->date('d M Y')
                    ->color(function ($record) {
                        // Jika sudah selesai, beri warna hijau (opsional) atau kembalikan null
                        if ($record->status) {
                            return 'success';
                        }

                        if (!$record->rencana_selesai) {
                            return null;
                        }

                        $deadline = \Carbon\Carbon::parse($record->rencana_selesai)->endOfDay();
                        $now = \Carbon\Carbon::now();

                        // Menghitung sisa hari (negatif jika sudah lewat)
                        $daysLeft = $now->diffInDays($deadline, false);

                        if ($daysLeft < 0) {
                            return 'danger'; // Terlewat (Overdue) -> Merah
                        } elseif ($daysLeft <= 7) {
                            return 'warning'; // Mendekati deadline (H-7) -> Kuning/Warning
                        }

                        return null; // Masih lama -> Warna standar
                    })
                    ->icon(function ($record) {
                        if ($record->status || !$record->rencana_selesai) {
                            return null;
                        }

                        $deadline = \Carbon\Carbon::parse($record->rencana_selesai)->endOfDay();
                        $daysLeft = \Carbon\Carbon::now()->diffInDays($deadline, false);

                        if ($daysLeft < 0) {
                            return 'heroicon-m-x-circle'; // Ikon silang merah
                        } elseif ($daysLeft <= 7) {
                            return 'heroicon-m-exclamation-triangle'; // Ikon peringatan kuning
                        }

                        return null;
                    })
                    ->tooltip(function ($record) {
                        if ($record->status || !$record->rencana_selesai) {
                            return null;
                        }

                        $deadline = \Carbon\Carbon::parse($record->rencana_selesai)->endOfDay();
                        $daysLeft = (int) \Carbon\Carbon::now()->diffInDays($deadline, false);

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
                Action::make('restore_additional_tasks')
                    ->visible(function () {
                        return $this->ownerRecord->linimasaProgramKerja()->exists() && auth()->user()->hasRole('PIC');
                    })
                    ->hidden($this->ownerRecord->approvalProposal()->exists() && ! $this->ownerRecord->approvalProposal?->status_approved?->isRejected())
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
                    ->requiresConfirmation()
                    ->modalHeading('Tarik Data Linimasa Event Project?')
                    ->hidden(function () {
                        $idEvent = $this->ownerRecord->id;

                        return LinimasaProgramKerja::whereNotNull('id_aktivitas_kunci')
                            ->where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                            ->exists();
                    })
                    ->action(function () {
                        $this->syncLinimasa();
                    }),
                CreateAction::make()
                    ->label('Tambah linimasa')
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
                    ->modalHeading('Preview PDF')
                    ->modalContent(fn($record): View => view('filament.components.pdf-preview', [
                        'url' => Storage::url($record->url_file),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_pdf')
                            ->label('Download PDF')
                            ->icon('heroicon-o-arrow-down-tray') // Swapped to the standard heroicon v2 download icon
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->url_file);

                                if (! file_exists($path)) {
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
                    ->after(function (LinimasaProgramKerja $record) {
                        if ($record->id_employee) {
                            app(\App\Services\CreateUserForEmployee::class)->execute($record->id_employee, picLinimasa: true);
                        }
                        $this->dispatch('linimasaUpdated');
                    }),
                DeleteAction::make()
                    ->after(function () {
                        $this->dispatch('linimasaUpdated');
                    })

                // DissociateAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(function () {
                            $this->dispatch('linimasaUpdated');
                        })
                ]),
            ]);
    }

    protected function syncLinimasa()
    {
        // Inisiasi Variabel Dasar
        $record = $this->ownerRecord;
        $tanggalId = $record->id;
        $programKerjaId = $record->id_program_kerja;
        $employeeId = auth()->user()?->employee?->id;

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
        $tanggalMulaiEvent = $record->tanggal_mulai_kegiatan;
        $tanggalSelesaiEvent = $record->tanggal_selesai_kegiatan;

        // Catatan: Biasanya logika mencari rentang tanggal adalah: tanggal_mulai <= event dan tanggal_selesai >= event
        $quartalDate = QuartalDate::where('tanggal_mulai', '<=', $tanggalMulaiEvent)
            ->where('tanggal_selesai', '>=', $tanggalMulaiEvent)
            ->first();

        if (!$quartalDate) {
            $quartalDate = QuartalDate::first();
        }

        // --- MODIFIKASI DIMULAI DI SINI ---
        // Menambahkan slug berdasarkan mapping route dengan mengganti {record} menjadi $tanggalId
        $additionalTasks = [
            ['kegiatan' => 'Menentukan PIC Event', 'output' => 'PIC Event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit"],
            ['kegiatan' => 'Sinkronisasi budget event', 'output' => 'Budget event tersinkronisasi', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}?relation=budget"],
            ['kegiatan' => 'Membuat tujuan event', 'output' => 'Tujuan event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/tujuan"],
            ['kegiatan' => 'Membuat daftar materi event', 'output' => 'Daftar materi event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/materi"],
            ['kegiatan' => 'Membuat daftar panitia', 'output' => 'Daftar panitia event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/panitia"],
            ['kegiatan' => 'Membuat daftar kebutuhan', 'output' => 'Daftar kebutuhan event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/kebutuhan"],
            ['kegiatan' => 'Membuat daftar rundown', 'output' => 'Daftar rundown event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/rundown"],
            ['kegiatan' => 'Membuat daftar SDM non panitia', 'output' => 'Daftar SDM non panitia event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit/sdmNonPanitia"],
        ];

        foreach ($additionalTasks as $task) {
            $minTanggal = null;
            $maxTanggal = null;

            if ($task['input_phase'] === 'Planning' && $quartalDate) {
                $minTanggal = Carbon::parse($quartalDate->tanggal_mulai)->subMonth();
                $maxTanggal = Carbon::parse($quartalDate->tanggal_mulai)->subWeeks(2);
            }
            // Fallback jika QuartalDate tidak ditemukan (menghindari error null database)
            else {
                $minTanggal = now();
                $maxTanggal = now();
            }

            LinimasaProgramKerja::updateOrCreate(
                [
                    'kegiatan' => $task['kegiatan'],
                    'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                ],
                [
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $minTanggal,
                    'rencana_selesai' => $maxTanggal,
                    'output' => $task['output'],
                    // Update bagian slug agar mengambil dari array task
                    'slug' => $task['slug'] ?? null,
                    'status' => 0,
                    // Mengambil input_phase dinamis dari array, jangan di-hardcode 'Planning'
                    'input_phase' => $task['input_phase']
                ]
            );
        }
        // --- MODIFIKASI SELESAI ---

        // Sync data dari Aktivitas Kunci (Bawaan Asli)
        $aktivitasList = AktivitasKunci::query()
            ->join('fase_program_kerja', 'aktivitas_kunci.id_fase_program_kerja', '=', 'fase_program_kerja.id')
            ->join('fase_aktifitas', 'fase_program_kerja.id_fase_aktifitas', '=', 'fase_aktifitas.id')
            ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
            ->orderByRaw("
            FIELD(fase_aktifitas.fase, 
                'Design', 
                'Planning', 
                'Preparation', 
                'Implementation and Monitoring', 
                'Reporting and Evaluation'
            )
        ")
            ->select('aktivitas_kunci.*')
            ->with(['faseProgramKerja.faseAktifitas'])
            ->get();

        foreach ($aktivitasList as $aktivitas) {
            $fase = $aktivitas->faseProgramKerja->faseAktifitas->fase;

            if ($fase == "Design") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => $aktivitas->created_at,
                        'rencana_selesai' => $aktivitas->updated_at,
                        'aktual_selesai' => $aktivitas->updated_at,
                        'status' => 1,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Planning") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => Carbon::parse($quartalDate->tanggal_mulai)->subMonth(),
                        'rencana_selesai' => Carbon::parse($quartalDate->tanggal_mulai)->subWeeks(2),
                        'status' => 0,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Preparation") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => Carbon::parse($tanggalMulaiEvent)->subMonth(),
                        'rencana_selesai' => Carbon::parse($tanggalSelesaiEvent)->subWeek(),
                        'status' => 0,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Implementation and Monitoring") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => $tanggalMulaiEvent,
                        'rencana_selesai' => $tanggalSelesaiEvent,
                        'status' => 0,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else if ($fase == "Reporting and Evaluation") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => Carbon::parse($tanggalSelesaiEvent)->addDay(),
                        'rencana_selesai' => Carbon::parse($tanggalSelesaiEvent)->addWeeks(2),
                        'status' => 0,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'status' => 0,
                        'input_phase' => $fase
                    ]
                );
            }
        }

        Notification::make()
            ->title('Penarikan data berhasil')
            ->success()
            ->send();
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
            ['kegiatan' => 'Menentukan PIC Event', 'output' => 'PIC Event', 'input_phase' => 'Planning', 'slug' => "{$tanggalId}/edit"],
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
            if (! in_array($task['kegiatan'], $existingTaskNames)) {

                // Tentukan tanggal berdasarkan fase
                $isPlanning = $task['input_phase'] === 'Planning' && $quartalDate;
                $minTanggal = $isPlanning ? $planningMinTanggal : $defaultTanggal;
                $maxTanggal = $isPlanning ? $planningMaxTanggal : $defaultTanggal;

                LinimasaProgramKerja::create([
                    'kegiatan' => $task['kegiatan'],
                    'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $minTanggal,
                    'rencana_selesai' => $maxTanggal,
                    'output' => $task['output'],
                    'slug' => $task['slug'] ?? null,
                    'status' => 0,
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
    }
}
