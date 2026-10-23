<?php

namespace App\Filament\Pages\Penjadwalan;

use App\Jobs\ProcessClassSchedules;
use App\Jobs\ExportJadwalKelasJob;
use App\Models\Export;
use App\Models\JamIstirahatEfektifKelas;
use App\Models\JamPelajaranEfektifKelas;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Models\PenjadwalanKategori;
use App\Models\PenjadwalanKelas;
use App\Utils\Penjadwalan\GenerateStudyScheduleUtils;
use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

class ManageEffectiveWeeks extends Page implements HasForms, HasTable
{
    use HasPageShield;
    use InteractsWithForms;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Briefcase;

    protected static ?string $navigationLabel = 'Minggu Efektif Belajar';

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Minggu Efektif Belajar';

    protected string $view = 'filament.pages.penjadwalan.manage-effective-weeks';

    protected ?string $pollingInterval = '7s';

    /**
     * ID record export yang sedang berjalan di background.
     * Di-poll via wire:poll untuk trigger auto-download saat selesai.
     */
    public ?int $pendingExportId = null;

    public function table(Table $table): Table
    {
        $user = Auth::user();

        return $table
            ->query(
                PenjadwalanEfektifKelas::query()
                    ->whereHas('penjadwalanEfektif', function (Builder $query) use ($user) {
                        $query->whereIn('id_unit', $user->organizationIds());
                    })
                    ->with(['penjadwalanEfektif.kelas', 'penjadwalanKelas'])

            )
            ->groups([

                Group::make('penjadwalanEfektif.kelas.nama_kelas')
                    ->label('Kelas')
                    ->collapsible(),
            ])
            ->defaultGroup('penjadwalanEfektif.kelas.nama_kelas')
            ->columns([
                TextColumn::make('penjadwalanEfektif.tanggal_mulai')
                    ->label('Tanggal')
                    ->date('d F Y')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('penjadwalanKelas.nama_hari')
                    ->label('Hari')
                    ->searchable()
                    ->badge(),

                TextColumn::make('penjadwalanEfektif.kelas.nama_kelas')
                    ->label('Kelas')
                    ->searchable()
                    ->badge()
                    ->toggleable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn($state) => $state ? 'Active' : 'Inactive')
                    ->colors([
                        'success' => fn($state) => $state,
                        'danger' => fn($state) => ! $state,
                    ])
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['penjadwalanEfektif.kelas.nama_kelas'],
                optionalColumns: ['penjadwalanEfektif.kelas.nama_kelas'],
            ))
            ->filters([
                SelectFilter::make('id_kelas')
                    ->label('Filter Kelas')
                    ->relationship('penjadwalanEfektif.kelas', 'nama_kelas', function ($query) use ($user) {
                        return $query->whereIn('id_organization', $user->organizationIds());
                    }),
            ])
            ->defaultPaginationPageOption(25)
            ->headerActions([
                Action::make('export_jadwal_kelas')
                    ->label('Export Jadwal Kelas')
                    ->color('success')
                    ->icon('heroicon-o-document-arrow-down')
                    ->schema(function () {
                        $user = Auth::user();
                        $isPrivileged = $user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT']);

                        $schema = [];

                        // Filter Unit hanya untuk role privileged (SUPER_ADMIN dll).
                        // Non-privileged otomatis di-scope ke unit sendiri di handler.
                        if ($isPrivileged) {
                            $schema[] = Select::make('id_organization')
                                ->label('Unit / Divisi')
                                ->options(
                                    Organization::pendidikan()
                                        ->orderBy('nama_organization')
                                        ->pluck('nama_organization', 'id')
                                        ->toArray()
                                )
                                ->placeholder('Semua Unit (multi-sheet per kelas)')
                                ->searchable()
                                ->preload()
                                ->live();
                        }

                        $schema[] = Select::make('id_kelas')
                            ->label('Kelas')
                            ->options(function (Get $get) use ($user, $isPrivileged) {
                                $orgId = $get('id_organization');

                                // Privileged tanpa pilih unit → semua kelas lintas unit.
                                // Privileged pilih unit → kelas unit itu.
                                // Non-privileged → selalu unit sendiri (ignore input).
                                if ($isPrivileged) {
                                    $query = Kelas::query()->orderBy('nama_kelas');
                                    if (filled($orgId)) {
                                        $query->where('id_organization', $orgId);
                                    }
                                } else {
                                    $query = Kelas::whereIn('id_organization', $user->organizationIds())
                                        ->orderBy('nama_kelas');
                                }

                                return $query->pluck('nama_kelas', 'id');
                            })
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->placeholder('Semua Kelas (multi-sheet per kelas)');

                        return $schema;
                    })
                    ->action(function (array $data) {
                        $user = Auth::user();
                        $isPrivileged = $user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'PIC', 'PIC_EVENT']);
                        $orgId = $data['id_organization'] ?? null;

                        $query = Kelas::query()
                            ->with([
                                'jenjang',
                                'organization',
                                'penjadwalanKelas.jamPelajaran',
                                'penjadwalanKelas.jamIstirahat',
                                'penjadwalanEfektif.penjadwalanEfektifKelas.jamPelajaranEfektifKelas',
                                'penjadwalanEfektif.penjadwalanEfektifKelas.jamIstirahatEfektifKelas',
                                'penjadwalanEfektif.penjadwalanEfektifKelas.penjadwalanKelas',
                            ])
                            ->orderBy('nama_kelas');

                        // Scope: privileged → unit terpilih atau semua unit;
                        // non-privileged → unit sendiri saja.
                        if ($isPrivileged) {
                            if (filled($orgId)) {
                                $query->where('id_organization', $orgId);
                            }
                        } else {
                            $query->whereIn('id_organization', $user->organizationIds());
                        }

                        $kelasIds = $data['id_kelas'] ?? [];
                        if (! empty($kelasIds)) {
                            $query->whereIn('id', $kelasIds);
                        }

                        // Serialize query (membawa filter + ACL + eager-load) agar bisa
                        // diproses di queue job tanpa akses state Livewire.
                        $serialized = EloquentSerializeFacade::serialize($query);

                        $export = Export::create([
                            'id_user' => $user->id,
                            'type' => 'jadwal_kelas',
                            'file_name' => 'Jadwal_Kelas_' . now()->format('Y_m_d') . '.xlsx',
                            'serialized_query' => $serialized,
                            'status' => 'pending',
                        ]);

                        ExportJadwalKelasJob::dispatch($export->id);

                        // Simpan ke property agar wire:poll bisa memantau statusnya
                        $this->pendingExportId = $export->id;

                        Notification::make()
                            ->title('Export sedang diproses di background')
                            ->body('File akan otomatis terdownload setelah selesai. Tutup halaman ini hanya jika sudah selesai.')
                            ->success()
                            ->send();
                    }),
                Action::make('manage_weeks')
                    ->label('Atur Minggu Efektif')
                    ->icon('heroicon-o-plus-circle')
                    ->modalWidth('7xl')
                    ->modalHeading('Atur Minggu Efektif Belajar')
                    ->modalDescription('Pilih minggu-minggu yang akan dijadikan minggu efektif belajar.')
                    ->modalSubmitActionLabel('Simpan Jadwal')
                    ->schema([

                        Actions::make([
                            Action::make('save_top')
                                ->label('Simpan Jadwal')
                                ->icon('heroicon-m-check')
                                ->color('primary')
                                // Trik: Jadikan type='submit' agar tombol ini memicu 'submit' form utama modal
                                ->extraAttributes(['type' => 'submit']),
                        ])->alignRight(),
                        // 1. Year Selector with Arrows
                        Section::make()
                            ->schema([
                                Select::make('id_kelas')
                                    ->label('Pilih Kelas')
                                    ->options(function () {
                                        $user = Auth::user();
                                        $orgIds = $user->organizationIds();

                                        return Kelas::whereIn('id_organization', $orgIds)
                                            ->pluck('nama_kelas', 'id');
                                    })
                                    ->searchable()
                                    ->multiple()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set, Get $get) {

                                        $this->refreshCheckboxes($set, (int) $get('year'), $state);
                                    }),

                                TextInput::make('year')
                                    ->label('Tahun Pelajaran')
                                    ->default(now()->year)
                                    ->numeric()
                                    ->readOnly()
                                    ->extraInputAttributes(['class' => 'text-center font-bold text-lg'])
                                    // Arrow Back (Previous Year)
                                    ->prefixAction(
                                        Action::make('prev_year')
                                            ->icon('heroicon-m-chevron-left')
                                            ->action(function (Get $get, Set $set) {
                                                $newYear = intval($get('year')) - 1;
                                                $set('year', $newYear);
                                                // Clear all week checkboxes when year changes
                                                $this->refreshCheckboxes($set, $newYear, $get('id_kelas'));
                                            })
                                    )
                                    // Arrow Forward (Next Year)
                                    ->suffixAction(
                                        Action::make('next_year')
                                            ->icon('heroicon-m-chevron-right')
                                            ->action(function (Get $get, Set $set) {
                                                $newYear = intval($get('year')) + 1;
                                                $set('year', $newYear);
                                                // Clear all week checkboxes when year changes
                                                $this->refreshCheckboxes($set, $newYear, $get('id_kelas'));
                                            })

                                    )
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set) {

                                        $this->clearWeekCheckboxes($set, intval(value: $state));
                                    }),
                            ]),

                        // 2. Dynamic Grid of Months/Weeks
                        Grid::make(2)
                            ->schema(fn(Get $get) => $this->generateMonthSchemas((int) $get('year'), $get('id_kelas')))
                            // Key helps re-render if year changes. We don't key by class ID anymore to avoid heavy dom thrashing on multiselect
                            ->key(fn(Get $get) => 'weeks_grid_' . ((int) $get('year') ?: now()->year)),
                    ])
                    ->action(function (array $data) {
                        $this->saveWeeks($data);
                    }),
                CreateAction::make('tambah_penjadwalan')
                    // We keep the model as PenjadwalanEfektifKelas to match the table,
                    // but we will override the creation logic entirely in the ->action()
                    ->model(PenjadwalanEfektifKelas::class)
                    ->label('Tambah Penjadwalan Efektif')
                    ->icon('heroicon-o-plus')
                    ->schema([
                        Section::make()->schema([
                            Select::make('id_kelas')
                                ->options(function () {
                                    $user = Auth::user();

                                    return Kelas::whereIn('id_organization', $user->organizationIds())
                                        ->pluck('nama_kelas', 'id');
                                })
                                ->label('Kelas')
                                ->searchable()
                                ->required()
                                ->preload(),

                            Select::make('kategori')
                                ->relationship('penjadwalanEfektif.kategoriPenjadwalan', 'name') // We just need a simple select here, but we can't easily use relationship() since this form isn't bound to the parent model. Let's use options().
                                ->options(PenjadwalanKategori::pluck('name', 'id'))
                                ->label('Kategori')
                                ->searchable()
                                ->preload()
                                ->required(),

                            TextInput::make('nama')
                                ->default('Pembelajaran Efektif')
                                ->label('Nama Penjadwalan')
                                ->required()
                                ->maxLength(255),

                        ])
                            ->compact()
                            ->columns(3)
                            ->columnSpanFull(),

                        Section::make()->schema([
                            DatePicker::make('tanggal_mulai')
                                ->label('Tanggal Mulai')
                                ->required(),
                            DatePicker::make('tanggal_selesai')
                                ->label('Tanggal Selesai')
                                ->afterOrEqual('tanggal_mulai')
                                ->required(),
                        ])->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->action(function (array $data) {
                        $user = Auth::user();
                        $classId = $data['id_kelas'];

                        // Create period between start and end dates
                        $period = CarbonPeriod::create($data['tanggal_mulai'], $data['tanggal_selesai']);

                        DB::beginTransaction();
                        try {
                            foreach ($period as $date) {
                                $dateStr = $date->format('Y-m-d');
                                $namaHari = $date->locale('id')->isoFormat('dddd');

                                // 1. Ensure PenjadwalanEfektif exists for this day
                                $efektif = PenjadwalanEfektif::firstOrCreate(
                                    [
                                        'id_kelas' => $classId,
                                        'tanggal_mulai' => $dateStr,
                                    ],
                                    [
                                        'id_unit' => $user->organizationId(),
                                        'nama' => $data['nama'],
                                        'kategori' => $data['kategori'],
                                        'tanggal_selesai' => $dateStr, // Keep it single-day based on your logic
                                        'created_by' => $user->organizationId(),
                                    ]
                                );

                                // 2. Find Master Class Schedule for this day of the week
                                $penjadwalanKelas = PenjadwalanKelas::where('id_kelas', $classId)
                                    ->where('nama_hari', $namaHari)
                                    ->first();

                                // 3. Attach EfektifKelas if it doesn't already exist

                                if ($penjadwalanKelas) {
                                    $mulai = Carbon::parse($penjadwalanKelas->jam_efektif_mulai_pembelajaran);
                                    $selesai = Carbon::parse($penjadwalanKelas->jam_efektif_selesai_pembelajaran);

                                    $durasiJp = $mulai->diffInHours($selesai, true);

                                    $efektifKelas = PenjadwalanEfektifKelas::create([
                                        'id_penjadwalan_efektif' => $efektif->id,
                                        'id_penjadwalan_kelas' => $penjadwalanKelas->id,
                                        'jam_mulai_sekolah' => $penjadwalanKelas->jam_mulai_sekolah,
                                        'jam_selesai_sekolah' => $penjadwalanKelas->jam_selesai_sekolah,
                                        'jam_efektif_mulai_pembelajaran' => $penjadwalanKelas->jam_efektif_mulai_pembelajaran,
                                        'jam_efektif_selesai_pembelajaran' => $penjadwalanKelas->jam_efektif_selesai_pembelajaran,
                                        'durasi_jp' => $durasiJp,
                                    ]);

                                    // --- COPY JAM PELAJARAN (MASTER -> EFEKTIF) ---
                                    $jamPelajaranMaster = $penjadwalanKelas->jamPelajaran->map(function ($jp) use ($efektifKelas) {
                                        return [
                                            'id_penjadwalan_efektif_kelas' => $efektifKelas->id,
                                            'jam_mulai' => $jp->jam_mulai,
                                            'jam_selesai' => $jp->jam_selesai,
                                            'created_at' => now(),
                                            'updated_at' => now(),
                                        ];
                                    })->toArray();
                                    JamPelajaranEfektifKelas::insert($jamPelajaranMaster);

                                    // --- COPY JAM ISTIRAHAT (MASTER -> EFEKTIF) ---
                                    $jamIstirahatMaster = $penjadwalanKelas->jamIstirahat->map(function ($istirahat) use ($efektifKelas) {
                                        return [
                                            'id_penjadwalan_efektif_kelas' => $efektifKelas->id,
                                            'jam_mulai' => $istirahat->jam_mulai,
                                            'jam_selesai' => $istirahat->jam_selesai,
                                            'created_at' => now(),
                                            'updated_at' => now(),
                                        ];
                                    })->toArray();
                                    JamIstirahatEfektifKelas::insert($jamIstirahatMaster);
                                }
                            }
                            DB::commit();
                            Notification::make()->title('Jadwal efektif berhasil ditambahkan!')->success()->send();
                        } catch (\Exception $e) {
                            DB::rollBack();
                            Notification::make()->title('Error')->body($e->getMessage())->danger()->send();
                        }
                    }),

                CreateAction::make('tambah_efektif_kelas')
                    ->label('Tambah Jadwal Harian') // Or whatever makes sense to distinguish it
                    ->icon('heroicon-o-calendar-days')
                    ->model(PenjadwalanEfektifKelas::class)
                    ->modalHeading('Buat Jadwal Harian Spesifik')
                    ->modalWidth('4xl')
                    // We can reuse the exact same schema we use for editing!
                    ->schema($this->editSchema())
                    // Ensure relationships (like repeater items) save correctly on creation
                    ->mutateDataUsing(function (array $data): array {
                        // You might need to clean up any temporary UI states here if needed,
                        // but normally Filament's relationship() handles the repeater data cleanly.
                        return $data;
                    })
                    ->successNotificationTitle('Jadwal harian berhasil ditambahkan!'),

            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading('Edit Jadwal Efektif Harian')
                    ->modalWidth('3xl')
                    ->schema(self::editSchema()),
                ViewAction::make()
                    ->modalHeading('Lihat Jadwal Efektif Harian')
                    ->modalWidth('3xl')
                    ->schema(self::editSchema()),
                DeleteAction::make()
                    ->after(function (PenjadwalanEfektifKelas $record) {
                        $parent = $record->penjadwalanEfektif;
                        if ($parent && $parent->penjadwalanEfektifKelas()->count() == 0) {
                            $parent->delete();
                        }
                    }),
            ]);
    }

    /**
     * Dipanggil oleh wire:poll. Cek status export yang sedang pending.
     * Saat completed → dispatch event browser agar JS trigger download.
     * Saat failed → tampilkan notifikasi error.
     */
    public function checkExportStatus(): void
    {
        if (! $this->pendingExportId) {
            return;
        }

        $export = Export::find($this->pendingExportId);

        if (! $export) {
            $this->pendingExportId = null;
            return;
        }

        if ($export->isCompleted()) {
            $this->pendingExportId = null;

            // Trigger download di browser via event
            $this->dispatch('export-ready', url: route('export.jadwal.download', $export));
        } elseif ($export->isFailed()) {
            $this->pendingExportId = null;

            Notification::make()
                ->title('Export gagal')
                ->body($export->error ?? 'Terjadi kesalahan saat memproses export.')
                ->danger()
                ->send();
        }
        // Jika masih pending → tidak melakukan apa-apa, poll lanjut
    }

    private function editSchema(): array
    {
        $generateScheduleFn = function (Set $set, Get $get) {
            $start = $get('jam_efektif_mulai_pembelajaran');
            $end = $get('jam_efektif_selesai_pembelajaran');
            $durasi = (int) $get('durasi_jp');
            $breaksData = $get('jamIstirahatEfektifKelas') ?? [];

            // Jika data belum lengkap, jangan lakukan generate
            if (! $start || ! $end || $durasi <= 0) {
                return;
            }

            // Format jam istirahat agar sesuai dengan parameter GenerateStudyScheduleUtils
            $breaks = [];
            foreach ($breaksData as $break) {
                if (! empty($break['jam_mulai']) && ! empty($break['jam_selesai'])) {
                    $breaks[] = [
                        'jam_mulai' => $break['jam_mulai'],
                        'jam_selesai' => $break['jam_selesai'],
                    ];
                }
            }

            // Eksekusi utility class anda
            $generatedJp = GenerateStudyScheduleUtils::generateSchedulesList($start, $end, $durasi, $breaks);

            // Format hasilnya menjadi array dengan key UUID agar bisa dibaca oleh Filament Repeater
            $repeaterData = [];
            foreach ($generatedJp as $jp) {
                $repeaterData[(string) Str::uuid()] = [
                    'jam_mulai' => $jp['jam_mulai'] ?? $jp['start'], // Sesuaikan dengan key output dari Utils anda
                    'jam_selesai' => $jp['jam_selesai'] ?? $jp['end'], // Sesuaikan dengan key output dari Utils anda
                ];
            }

            // Update state repeater jamPelajaranEfektifKelas secara live
            $set('jamPelajaranEfektifKelas', $repeaterData);
        };

        return [
            Section::make('Relasi Minggu Efektif')
                ->description('Pilih atau edit minggu efektif untuk jadwal ini.')
                ->schema([
                    Select::make('filter_tahun')
                        ->label('Filter Tahun')
                        ->options([
                            2026 => '2026',
                            2027 => '2027',
                            2028 => '2028',
                            2029 => '2029',
                            2030 => '2030',
                            2031 => '2031',
                        ])
                        ->default(now()->year)
                        ->live(),
                    // 1. Dropdown for Penjadwalan Efektif (The Date/Event)
                    Select::make('id_penjadwalan_efektif')
                        ->label('Jadwal Efektif (Tanggal & Aktivitas)')
                        ->searchable()
                        ->getSearchResultsUsing(function (string $search, Get $get) {

                            return $this->searchEffectiveDataInInput($search, $get);
                        })
                        ->getOptionLabelUsing(function ($value) {
                            $record = PenjadwalanEfektif::with('kelas')->find($value);

                            if (! $record) {
                                return null;
                            }

                            return
                                Carbon::parse($record->tanggal_mulai)
                                ->locale('id')
                                ->translatedFormat('d F Y')
                                . ' — ' . $record->nama
                                . ($record->kelas ? ' (' . $record->kelas->nama_kelas . ')' : '');
                        })
                        ->preload()
                        ->required()
                        ->columnSpanFull()
                        // Allows the user to click an "Edit" button to change the parent record's date/name directly
                        ->editOptionForm([
                            TextInput::make('nama')
                                ->label('Nama Aktivitas')
                                ->required(),
                            DatePicker::make('tanggal_mulai')
                                ->label('Tanggal Mulai')
                                ->required(),
                            DatePicker::make('tanggal_selesai')
                                ->label('Tanggal Selesai')
                                ->required(),
                        ]),

                    // 2. Dropdown for Penjadwalan Kelas (The Master Day Template)
                    Select::make('id_penjadwalan_kelas')
                        ->label('Blueprint Hari')
                        ->relationship(
                            name: 'penjadwalanKelas',
                            titleAttribute: 'nama_hari',
                            modifyQueryUsing: fn($query) => $query->whereHas('kelas', function ($q) {
                                $q->whereIn('id_organization', Auth::user()->organizationIds());
                            })
                        )
                        ->getOptionLabelFromRecordUsing(
                            fn($record) => $record->nama_hari . ($record->kelas ? ' (' . $record->kelas->nama_kelas . ')' : '')
                        )
                        ->searchable()
                        ->preload()
                        ->required()
                        ->columnSpanFull(),

                    Select::make('status')
                        ->label('Status Jadwal')
                        ->options([
                            1 => 'Aktif',
                            0 => 'Non-Aktif',
                        ])
                        ->default(1)
                        ->required(),

                ]),

            // 3. The actual time fields for THIS specific day (PenjadwalanEfektifKelas)
            Section::make('Ubah Waktu')
                ->description('Sesuaikan waktu khusus untuk tanggal ini (otomatis terisi dari blueprint jadwal efektif).')
                ->schema([
                    TimePicker::make('jam_mulai_sekolah')
                        ->label('Jam Mulai Sekolah')
                        ->seconds(false)
                        ->required(),
                    TimePicker::make('jam_selesai_sekolah')
                        ->label('Jam Selesai Sekolah')
                        ->seconds(false)
                        ->required(),
                    TimePicker::make('jam_efektif_mulai_pembelajaran')
                        ->label('Jam Mulai Efektif Pembelajaran')
                        ->seconds(false)
                        ->live(debounce: 300) // Jika jam istirahat ditambah/dihapus, trigger ulang jadwal
                        ->afterStateUpdated($generateScheduleFn)
                        ->required(),
                    TimePicker::make('jam_efektif_selesai_pembelajaran')
                        ->label('Jam Selesai Efektif Pembelajaran')
                        ->seconds(false)
                        ->live(debounce: 300) // Jika jam istirahat ditambah/dihapus, trigger ulang jadwal
                        ->afterStateUpdated($generateScheduleFn)
                        ->required(),
                    TextInput::make('durasi_jp')
                        ->label('Durasi JP (Menit)')
                        ->numeric()
                        ->live(debounce: 300) // Jika jam istirahat ditambah/dihapus, trigger ulang jadwal
                        ->afterStateUpdated($generateScheduleFn)
                        ->required(),
                ])->columns(2),

            Section::make('Jam Istirahat')->schema([
                Repeater::make('jamIstirahatEfektifKelas')
                    ->relationship('jamIstirahatEfektifKelas')
                    ->table([
                        TableColumn::make('Jam mulai istirahat'),
                        TableColumn::make('Jam selesai istirahat'),
                    ])
                    ->schema([
                        Hidden::make('id'),
                        TimePicker::make('jam_mulai')->seconds(false),
                        TimePicker::make('jam_selesai')->seconds(false),
                    ])
                    ->addActionLabel('Tambah Waktu Istirahat')
                    ->live(debounce: 300) // Jika jam istirahat ditambah/dihapus, trigger ulang jadwal
                    ->afterStateUpdated($generateScheduleFn),
            ]),

            Section::make('Hasil Jam Pelajaran (Bisa Diedit Manual)')->schema([
                // Repeater ini akan otomatis menampilkan hasil dari $set('jamPelajaranEfektifKelas', ...)
                Repeater::make('jamPelajaranEfektifKelas')
                    ->relationship('jamPelajaranEfektifKelas')
                    ->table([
                        TableColumn::make('Jam Mulai'),
                        TableColumn::make('Jam Selesai'),
                    ])
                    ->schema([
                        TimePicker::make('jam_mulai')
                            ->seconds(false)
                            ->required(), // Added required so you don't save empty times
                        TimePicker::make('jam_selesai')
                            ->seconds(false)
                            ->required(),
                    ])
                    ->addActionLabel('Tambah Jam Pelajaran Manual')
                    ->defaultItems(0), // Mencegah form kosong otomatis terisi sebelum logic jalan
            ]),
        ];
    }

    /**
     * Dynamically generate Sections for each Month containing CheckboxLists for Weeks.
     */
    protected function generateMonthSchemas(int $year, $classIds): array
    {
        $schemas = [];

        if ($year < 1900) {
            $year = now()->year;
        }

        $singleClassId = (is_array($classIds) && count($classIds) === 1) ? $classIds[0] : null;

        $existingDates = [];
        if ($singleClassId) {
            $existingDates = PenjadwalanEfektif::query()
                ->where('nama', 'Pembelajaran Efektif')
                ->where('id_kelas', $singleClassId)
                ->whereYear('tanggal_mulai', $year)
                ->pluck('tanggal_mulai')
                ->map(fn($date) => substr((string) $date, 0, 10))
                ->toArray();
        }

        Carbon::setLocale('id');

        $startDate = Carbon::createFromDate($year, 1, 1);
        if (! $startDate->isMonday()) {
            $startDate->next(Carbon::MONDAY);
        }

        $weeks = [];
        $defaultChecked = [];

        $currentDate = $startDate->copy();
        $weekCounter = 1;

        $indoMonths = [
            'January' => 'Januari',
            'February' => 'Februari',
            'March' => 'Maret',
            'April' => 'April',
            'May' => 'Mei',
            'June' => 'Juni',
            'July' => 'Juli',
            'August' => 'Agustus',
            'September' => 'September',
            'October' => 'Oktober',
            'November' => 'November',
            'December' => 'Desember',
        ];

        while ($currentDate->year == $year) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->addDays(4);

            $monthLabel = $indoMonths[$weekStart->format('F')] . ' ' . $year;
            $value = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');

            if ($singleClassId) {
                $isWeekActive = false;
                $period = CarbonPeriod::create($weekStart, $weekEnd);
                foreach ($period as $date) {
                    if (in_array($date->format('Y-m-d'), $existingDates)) {
                        $isWeekActive = true;
                        break;
                    }
                }
                if ($isWeekActive) {
                    $defaultChecked[$monthLabel][] = $value;
                }
            }

            $startLabel = $weekStart->translatedFormat('d F');
            $endLabel = $weekEnd->translatedFormat('d F');

            $label = "Minggu {$weekCounter} — {$startLabel} - {$endLabel}";

            $weeks[$monthLabel][] = [
                'value' => $value,
                'label' => $label,
            ];

            $currentDate->addWeek();
            $weekCounter++;
        }

        foreach ($weeks as $monthName => $weekOptions) {
            $options = collect($weekOptions)->pluck('label', 'value')->toArray();
            $defaults = $defaultChecked[$monthName] ?? [];
            $slug = Str::slug($monthName);

            $schemas[] = Section::make($monthName)
                ->compact()
                ->key("section-{$slug}-{$year}")
                ->schema([
                    CheckboxList::make('weeks_' . $slug)
                        ->label('')
                        ->hiddenLabel()
                        ->options($options)
                        ->default($defaults)
                        ->columns(1)
                        ->bulkToggleable()
                        ->key("chk-{$slug}-{$year}"),
                ]);
        }

        if (empty($schemas)) {
            $schemas[] = Section::make('Info')
                ->schema([
                    TextEntry::make('empty')
                        ->state('Tidak ada minggu efektif yang ditemukan untuk tahun ini (cek tanggal Senin pertama).'),
                ]);
        }

        return $schemas;
    }

    protected function refreshCheckboxes(Set $set, int $year, $classIds): void
    {
        // 1. If 0 classes selected: Clear everything.
        // 2. If 1 class selected: Load its schedule from DB.
        // 3. If >1 classes selected: DO NOTHING.
        //    (This allows user to select Class A [loads schedule], then select Class B [keeps A's schedule visible], then Save [applies to both])

        if (empty($classIds)) {
            // Clear all
            $indoMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            foreach ($indoMonths as $month) {
                $slug = Str::slug($month . ' ' . $year);
                $set('weeks_' . $slug, []);
            }

            return;
        }

        // If multiple, preserve current state (don't overwrite from DB)
        if (count($classIds) > 1) {
            return;
        }

        // Exact 1 class selected: Load from DB
        $classId = $classIds[0];

        Carbon::setLocale('id');

        $existingDates = PenjadwalanEfektif::query()
            ->where('nama', 'Pembelajaran Efektif')
            ->where('id_kelas', $classId)
            ->whereYear('tanggal_mulai', $year)
            ->pluck('tanggal_mulai')
            ->map(fn($date) => substr((string) $date, 0, 10))
            ->toArray();

        $startDate = Carbon::createFromDate($year, 1, 1);
        if (! $startDate->isMonday()) {
            $startDate->next(Carbon::MONDAY);
        }

        $indoMonths = [
            'January' => 'Januari',
            'February' => 'Februari',
            'March' => 'Maret',
            'April' => 'April',
            'May' => 'Mei',
            'June' => 'Juni',
            'July' => 'Juli',
            'August' => 'Agustus',
            'September' => 'September',
            'October' => 'Oktober',
            'November' => 'November',
            'December' => 'Desember',
        ];

        $currentDate = $startDate->copy();
        $monthWeeks = [];

        while ($currentDate->year == $year) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->addDays(4);

            $monthLabel = $indoMonths[$weekStart->format('F')] . ' ' . $year;
            $value = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');

            // Check if active
            $isWeekActive = false;
            $period = CarbonPeriod::create($weekStart, $weekEnd);
            foreach ($period as $date) {
                if (in_array($date->format('Y-m-d'), $existingDates)) {
                    $isWeekActive = true;
                    break;
                }
            }

            if ($isWeekActive) {
                $monthWeeks[$monthLabel][] = $value;
            }

            $currentDate->addWeek();
        }

        // Apply state
        foreach ($monthWeeks as $monthName => $weeks) {
            $slug = Str::slug($monthName);
            $set('weeks_' . $slug, $weeks);
        }

        // Clear empty months
        $allMonths = array_values($indoMonths);
        foreach ($allMonths as $month) {
            $monthLabel = $month . ' ' . $year;
            $slug = Str::slug($monthLabel);
            if (! isset($monthWeeks[$monthLabel])) {
                $set('weeks_' . $slug, []);
            }
        }
    }

    public function saveWeeks(array $data): void
    {
        $user = Auth::user();

        // Send the heavy lifting to the background queue
        ProcessClassSchedules::dispatch($data, $user);

        // Immediately send a success response to the UI
        Notification::make()
            ->title('Proses Berhasil Dimulai')
            ->body('Proses jadwal berhasil dan sedang diproses di latar belakang. Ini mungkin memakan waktu beberapa saat.')
            ->success()
            ->send();
    }

    public function saveWeeksOld(array $data): void
    {
        $user = Auth::user();
        $year = intval($data['year']);
        $classIds = $data['id_kelas'] ?? [];

        // if (empty($classIds)) {
        //     Notification::make()->title('Error')->body('Pilih minimal satu kelas.')->danger()->send();

        //     return;
        // }

        // 1. Identify SELECTED ranges
        $selectedRanges = [];
        foreach ($data as $key => $values) {
            if (Str::startsWith($key, 'weeks_') && is_array($values)) {
                $selectedRanges = array_merge($selectedRanges, $values);
            }
        }

        // 2. Identify ALL POSSIBLE ranges for this year (Universe of weeks)
        $allYearWeeks = [];
        $startDate = Carbon::createFromDate($year, 1, 1);
        if (! $startDate->isMonday()) {
            $startDate->next(Carbon::MONDAY);
        }
        $currentDate = $startDate->copy();
        while ($currentDate->year == $year) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->addDays(4);
            $val = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');
            $allYearWeeks[] = $val;
            $currentDate->addWeek();
        }

        DB::beginTransaction();

        try {

            DB::commit();

            Notification::make()
                ->title('Berhasil')
                ->body($createdCount . ' Jadwal disimpan untuk ' . count($classIds) . ' kelas.')
                ->success()
                ->send();
        } catch (\Exception $e) {
            DB::rollBack();
            Notification::make()
                ->title('Terjadi Kesalahan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function searchEffectiveDataInInput(string $search, Get $get)
    {
        $searchLower = strtolower($search);
        $bulanMap = ['januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12];
        $monthNumber = collect($bulanMap)->first(fn($num, $name) => str_contains($searchLower, $name));
        preg_match('/\b(20\d{2})\b/', $searchLower, $yearMatch);
        $year = $yearMatch[1] ?? null;
        preg_match('/\b([0-9]{1,2})\b/', $searchLower, $dayMatch);
        $day = $dayMatch[1] ?? null;
        $query = PenjadwalanEfektif::query()->with('kelas')->whereIn('id_unit', Auth::user()->organizationIds());
        if (! $year) {
            $query->whereYear('tanggal_mulai', $get('filter_tahun') ?? now()->year);
        }
        $query->where(function ($q) use ($search, $monthNumber, $day, $year) {
            $q->where('nama', 'like', "%{$search}%")->orWhereHas('kelas', function ($kelasQuery) use ($search) {
                $kelasQuery->where('nama_kelas', 'like', "%{$search}%");
            })->orWhere(function ($dateQuery) use ($monthNumber, $day, $year, $search) {
                if ($year) {
                    $dateQuery->whereYear('tanggal_mulai', $year);
                }
                if ($monthNumber) {
                    $dateQuery->whereMonth('tanggal_mulai', $monthNumber);
                }
                if ($day) {
                    $dateQuery->whereDay('tanggal_mulai', $day);
                }
                if (! $year && ! $monthNumber && ! $day) {
                    $dateQuery->where('tanggal_mulai', 'like', "%{$search}%");
                }
            });
        });

        return $query->limit(50)->get()->mapWithKeys(function ($record) {
            $label = Carbon::parse($record->tanggal_mulai)->locale('id')->translatedFormat('d F Y') . ' — ' . $record->nama . ($record->kelas ? ' (' . $record->kelas->nama_kelas . ')' : '');

            return [$record->id => $label];
        })->toArray();
    }
}
