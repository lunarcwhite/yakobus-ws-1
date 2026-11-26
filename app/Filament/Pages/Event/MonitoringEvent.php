<?php

namespace App\Filament\Pages\Event;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Exports\JadwalPelaksanaanEventExport;
use App\Exports\StatusWarnaKegiatanExport;
use App\Filament\Pages\Event\MonitoringDuplikatBudget;
use App\Jobs\ExportJadwalPelaksanaanJob;
use App\Models\Export;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\GenerateOccuranceDatesProject;
use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Filament\Filters\BulanSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Models\Employee;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use App\Enums\StatusActiveEvent;
use App\Imports\StatusWarnaKegiatanImport;
use App\Services\CreateUserForEmployee;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\EventPlanningHelper;
use EightyNine\ExcelImport\ExcelImportAction;


class MonitoringEvent extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.event.monitoring-event';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Flag;

    protected static ?string $navigationLabel = 'Monitoring Event';

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Monitoring Event';

    /**
     * ID record export yang sedang berjalan di background.
     * Di-poll via wire:poll untuk trigger auto-download saat selesai.
     */
    public ?int $pendingExportId = null;

    protected function getHeaderActions(): array
    {
        return [
            PageHeaderActionGroup::make('Pemeliharaan', [
                Action::make('monitoring_duplikat_budget')
                    ->label('Monitoring Duplikat Budget')
                    ->color('warning')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN'))
                    ->url(fn(): string => MonitoringDuplikatBudget::getUrl()),
                Action::make('cleansing_frekuensi')
                    ->label('Cleansing Frekuensi & Pencairan')
                    ->color('danger')
                    ->icon('heroicon-o-trash')
                    ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN'))
                    ->requiresConfirmation()
                    ->action(function () {
                        $events = TanggalPelaksanaanKegiatan::all();

                        $cleanedCount = 0;
                        foreach ($events as $event) {
                            // Only update single-tanggal recurring frequencies (Harian, Mingguan, BiWeekly, DuaMingguan)
                            if ($event->frekuensi !== \App\Enums\StatusFrekuensi::Sekali && $event->frekuensi->isSingleTanggal()) {
                                \App\Jobs\OccuranceDatesProjectJob::dispatch($event);
                                $cleanedCount++;
                            }
                        }

                        Notification::make()
                            ->title('Cleansing Selesai')
                            ->body("Berhasil membersihkan frekuensi untuk {$cleanedCount} event.")
                            ->success()
                            ->send();
                    }),
                Action::make('sinkronisasi_frekuensi_pertama_approved')
                    ->label('Sinkronisasi Frekuensi Pertama Approved')
                    ->color('warning')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN'))
                    ->requiresConfirmation()
                    ->modalHeading('Sinkronisasi Frekuensi Pertama Proposal Approved')
                    ->modalDescription('Menyinkronkan status_perencanaan menjadi Approved serta melengkapi data perencanaan dan persiapan yang masih kosong pada frekuensi pertama untuk event yang proposalnya sudah Approved Finance, tanpa menimpa progres linimasa atau pelaksanaan yang sudah berjalan.')
                    ->action(function () {
                        abort_unless(auth()->user()?->hasRole('SUPER_ADMIN'), 403);

                        $syncedCount = EventPlanningHelper::syncAllApprovedFirstFrequencies();

                        if ($syncedCount === 0) {
                            Notification::make()
                                ->title('Sudah Sinkron')
                                ->body('Seluruh event yang proposalnya sudah Approved Finance sudah sinkron pada frekuensi pertamanya.')
                                ->info()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Sinkronisasi Selesai')
                            ->body("Berhasil menyinkronkan {$syncedCount} event yang proposalnya sudah Approved Finance.")
                            ->success()
                            ->send();
                    }),
            ]),
            PageHeaderActionGroup::make('Impor / Ekspor', [
                ExcelImportAction::make('import_status_warna_kegiatan')
                    ->use(StatusWarnaKegiatanImport::class)
                    ->sampleFileExcel(
                        url: url('excel/status_warna_kegiatan'),
                        sampleButtonLabel: 'Download Sample Excel',
                        customiseActionUsing: fn(Action $action) => $action->color('secondary')
                            ->icon('heroicon-m-clipboard'),
                    )
                    ->label('Import Status Warna')
                    ->modalHeading('Import Status Warna Kegiatan')
                    ->modalDescription('Upload file Excel dengan kolom "event" dan "warna". File hasil Export Status Warna juga memakai "id_event" untuk memperbarui record secara tepat; jangan ubah kolom ID.')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN')),
                Action::make('export_status_warna_kegiatan')
                    ->label('Export Status Warna')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN'))
                    ->modalHeading('Export Status Warna Kegiatan')
                    ->modalDescription('Mengikuti filter dan pencarian tabel. Isi kolom warna di Excel, jangan mengubah id_event, lalu unggah melalui Import Status Warna.')
                    ->schema([
                        Toggle::make('hanya_belum_diisi')
                            ->label('Hanya event dengan status warna kosong')
                            ->default(true),
                    ])
                    ->action(function (array $data) {
                        abort_unless(auth()->user()?->hasRole('SUPER_ADMIN'), 403);

                        $query = clone $this->getFilteredTableQuery();
                        if ($data['hanya_belum_diisi']) {
                            $query->whereNull('id_status_warna_kegiatan');
                        }
                        $query->with(['statusWarnaKegiatan', 'programKerja.organization', 'employee']);

                        return \Maatwebsite\Excel\Facades\Excel::download(
                            new StatusWarnaKegiatanExport($query),
                            'Status_Warna_Event_' . now()->format('Y_m_d_His') . '.xlsx',
                        );
                    }),
                Action::make('export_jadwal')
                    ->label('Export Jadwal Pelaksanaan')
                    ->color('success')
                    ->icon('heroicon-o-document-arrow-down')
                    // ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN'))
                    ->schema([
                        Select::make('id_organization')
                            ->label('Unit / Divisi')
                            ->options(fn() => Organization::yangDitampilkan()->pluck('nama_organization', 'id'))
                            ->placeholder('Semua Unit (multi-sheet per unit)')
                            ->searchable(),
                    ])
                    ->action(function (array $data) {
                        $query = $this->getFilteredTableQuery();

                        if (! $query) {
                            Notification::make()
                                ->title('Tidak ada data')
                                ->warning()
                                ->send();
                            return;
                        }

                        $query->with([
                            'programKerja.organization',
                            'employee',
                            'biWeeklyDates',
                            'tanggalFrekuensiPelaksanaanProject' => fn($q) => $q->orderBy('tanggal_mulai'),
                            'tanggalFrekuensiPelaksanaanProject.employee',
                        ]);

                        $orgId = $data['id_organization'] ?? null;
                        if (filled($orgId)) {
                            $query->whereHas('programKerja', fn($q) => $q->where('id_organization', $orgId));
                        }

                        // Serialize query (membawa filter + ACL + eager-load) agar bisa
                        // diproses di queue job tanpa akses state Livewire.
                        $serialized = EloquentSerializeFacade::serialize($query);

                        $export = Export::create([
                            'id_user' => auth()->id(),
                            'type' => 'jadwal_pelaksanaan',
                            'file_name' => 'Jadwal_Pelaksanaan_Event_' . now()->format('Y_m_d') . '.xlsx',
                            'serialized_query' => $serialized,
                            'status' => 'pending',
                        ]);

                        ExportJadwalPelaksanaanJob::dispatch($export->id);

                        // Simpan ke property agar wire:poll bisa memantau statusnya
                        $this->pendingExportId = $export->id;

                        Notification::make()
                            ->title('Export sedang diproses di background')
                            ->body('File akan otomatis terdownload setelah selesai. Tutup halaman ini hanya jika sudah selesai.')
                            ->success()
                            ->send();
                    }),
            ]),
        ];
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

    public static function table(Table $table): Table
    {
        $query = TanggalPelaksanaanKegiatan::with([
            'programKerja',
            'statusWarnaKegiatan',
        ])->withExists(['tanggalFrekuensiPelaksanaanProject as has_duplicates' => function ($subQuery) {
            $subQuery->select('id_tanggal_pelaksanaan_kegiatan', 'tanggal_mulai')
                ->groupBy('id_tanggal_pelaksanaan_kegiatan', 'tanggal_mulai')
                ->havingRaw('COUNT(*) > 1');
        }]);
        $applyAcl = QueryUtils::applyAccessControl($query, 'programKerja', false, true);
        return $table
            ->query($applyAcl)
            ->striped()
            ->groups([
                Group::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->collapsible(),
            ])
            ->defaultGroup('programKerja.nama_program_kerja')
            ->columns([
                IconColumn::make('has_duplicates')
                    ->label('Duplikat')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('danger')
                    ->falseIcon('')
                    ->alignCenter(),
                TextColumn::make('nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('statusWarnaKegiatan.status')
                    ->label('Status Warna')
                    ->badge()
                    ->color(fn($record) => match (true) {
                        str_contains(strtolower($record->statusWarnaKegiatan?->status ?? ''), 'merah') => 'danger',
                        str_contains(strtolower($record->statusWarnaKegiatan?->status ?? ''), 'biru') => 'info',
                        str_contains(strtolower($record->statusWarnaKegiatan?->status ?? ''), 'kuning') => 'warning',
                        str_contains(strtolower($record->statusWarnaKegiatan?->status ?? ''), 'abu') => 'gray',
                        default => 'secondary',
                    })
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->hidden(fn() => auth()->user()->hasRole(['KEPALA_UNIT', 'UNIT']))
                    ->sortable(),
                TextColumn::make('employee.nama')
                    ->label('PIC')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record))
                    ->bulleted()
                    ->listWithLineBreaks(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->state(fn($record) => $record->is_active->getLabel())
                    ->color(fn($record) => $record->is_active->getColor())
                    ->badge()
            ])
            ->tap(fn(Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_kegiatan',
                    'statusWarnaKegiatan.status',
                    'programKerja.organization.nama_organization',
                    'employee.nama',
                ],
            ))
            ->filters([
                BulanSelectFilter::make('bulan_pelaksanaan')
                    ->forEventSchedule(),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Semua Status')
                    ->trueLabel('Hanya Event Aktif')
                    ->falseLabel('Hanya Event Nonaktif'),
                TernaryFilter::make('has_duplicates')
                    ->label('Filter Data Duplikat')
                    ->placeholder('Semua Data')
                    ->trueLabel('Hanya Data Duplikat')
                    ->falseLabel('Hanya Data Normal')
                    ->queries(
                        true: fn($query) => $query->whereHas('tanggalFrekuensiPelaksanaanProject', function ($subQuery) {
                            $subQuery->select('id_tanggal_pelaksanaan_kegiatan', 'tanggal_mulai')
                                ->groupBy('id_tanggal_pelaksanaan_kegiatan', 'tanggal_mulai')
                                ->havingRaw('COUNT(*) > 1');
                        }),
                        false: fn($query) => $query->whereDoesntHave('tanggalFrekuensiPelaksanaanProject', function ($subQuery) {
                            $subQuery->select('id_tanggal_pelaksanaan_kegiatan', 'tanggal_mulai')
                                ->groupBy('id_tanggal_pelaksanaan_kegiatan', 'tanggal_mulai')
                                ->havingRaw('COUNT(*) > 1');
                        }),
                    ),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->visible(auth()->user()->hasRole('SUPER_ADMIN')),
                Action::make('sinkronisasi_tanggal')
                    ->label('Sinkronisasi tanggal pelaksanaan')
                    ->color('success')
                    ->button()
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn($record) => $record->tanggal_mulai_kegiatan && !$record->tanggalFrekuensiPelaksanaanProject()->exists())
                    ->action(function ($record) {
                        \App\Jobs\OccuranceDatesProjectJob::dispatch($record);
                    })
                    ->successNotificationTitle('Berhasil membuat tanggal frekuensi event')
                    ->failureNotificationTitle('Gagal membuat tanggal frekuensi event'),
                Action::make('ubah_status')
                    ->label('Ubah Status')
                    ->color('info')
                    ->requiresConfirmation()
                    ->action(function (Model $record) {
                        if ($record->is_active == StatusActiveEvent::ACTIVE) {
                            return $record->update([
                                'is_active' => StatusActiveEvent::NON_ACTIVE
                            ]);
                        }
                        return $record->update([
                            'is_active' => StatusActiveEvent::ACTIVE
                        ]);
                    })
                    ->button()
                    ->successNotificationTitle('Berhasil mengubah status')
                    ->failureNotificationTitle('Gagal mengubah status'),
                Action::make('ubah_pic')
                    ->label('Ubah PIC')
                    ->color('warning')
                    ->icon('heroicon-o-user')
                    // ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN'))
                    ->schema([
                        Select::make('id_employee')
                            ->label('PIC')
                            ->options(Employee::query()->pluck('nama', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->fillForm(fn(Model $record): array => [
                        'id_employee' => $record->id_employee,
                    ])
                    ->action(function (Model $record, array $data) {
                        $newEmployeeId = !empty($data['id_employee']) ? (int) $data['id_employee'] : null;

                        $record->update([
                            'id_employee' => $newEmployeeId,
                        ]);

                        if ($newEmployeeId) {
                            app(CreateUserForEmployee::class)->execute($newEmployeeId, picEvent: true);

                            $record->tanggalFrekuensiPelaksanaanProject()
                                ->update([
                                    'id_employee' => $newEmployeeId,
                                ]);
                        }
                    })
                    ->button()
                    ->successNotificationTitle('Berhasil mengubah PIC')
                    ->failureNotificationTitle('Gagal mengubah PIC'),
                Action::make('lihat_persiapan')
                    ->label('Lihat Tanggal Pelaksanaan')
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn(Model $record): string => MonitoringTanggalPelaksanaan::getUrl(['record' => $record->id]))
                    ->button()
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(auth()->user()->hasRole('SUPER_ADMIN')),
                ]),
            ]);
    }
}
