<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\LinimasaEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Utils\Event\EventInvolvementHelper;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KeterlibatanLinimasaTableWidget extends TableWidget
{
    use InteractsWithPageFilters;

    public string $activeTab = 'all';

    protected static bool $isLazy = true;

    protected string|int|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.monitoring.keterlibatan-table-widget';

    public static function canView(): bool
    {
        return auth()->user()->hasRole(['PIC', 'PIC_EVENT']);
    }

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->table = $this->table($this->makeTable());
        }

        return $this->table;
    }

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        if ($property === 'table') {
            return $this->getTable();
        }

        return parent::__get($property);
    }

    public function getTabCounts(): array
    {
        $currentUserId = auth()->id();
        $currentEmployee = \App\Models\Employee::where('user_id', $currentUserId)->first();

        if (!$currentEmployee) {
            return ['all' => 0, 'own' => 0, 'other' => 0];
        }

        $baseQuery = $this->getBaseLinimasaQuery($currentEmployee);

        return EventInvolvementHelper::getInvolvementCounts(
            $baseQuery,
            $currentEmployee->id,
            'tanggalFrekuensi.tanggalPelaksanaanKegiatan'
        );
    }

    protected function getBaseLinimasaQuery($currentEmployee)
    {
        $linimasaQuery = LinimasaEventFrekuensi::query()
            ->where('linimasa_event_frekuensis.id_employee', $currentEmployee->id)
            ->with([
                'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.aktor',
                'tanggalFrekuensi.tanggalPelaksanaanKegiatan.employee',
                'employee',
            ])
            ->whereHas('tanggalFrekuensi')
            ->join('tanggal_frekuensi_pelaksanaan_projects', 'linimasa_event_frekuensis.id_tgl_frekuensi', '=', 'tanggal_frekuensi_pelaksanaan_projects.id')
            ->orderBy('tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai', 'asc')
            ->orderBy('linimasa_event_frekuensis.rencana_mulai', 'asc')
            ->select('linimasa_event_frekuensis.*');

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;
        if ($tahunPelajaran) {
            $linimasaQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($tahunPelajaran) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                        ->where('id_tahun_pelajaran', $tahunPelajaran);
                });
        }

        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize($this->filters['id_organization'] ?? null);
        if ($orgIds !== null) {
            $linimasaQuery->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($orgIds) {
                $q->whereIn('id_organization', $orgIds);
            });
        }

        $eventFilter = $this->filters['event_filter'] ?? 'recent_10';
        $statusSelesai = $this->filters['status_selesai'] ?? 'all';

        if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
            $linimasaQuery->whereHas('tanggalFrekuensi', fn($q) => $q->whereNull('lpj_submitted_at'));
        } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
            $linimasaQuery->whereHas('tanggalFrekuensi', fn($q) => $q->whereNotNull('lpj_submitted_at'));
        }

        if ($eventFilter === 'recent_10') {
            $linimasaQuery->limit(10);
        } elseif ($eventFilter === 'recent_20') {
            $linimasaQuery->limit(20);
        }

        $faseFilter = $this->filters['fase_filter'] ?? null;
        if ($faseFilter) {
            $mappedPhase = match ($faseFilter) {
                'Perencanaan' => 'Planning',
                'Persiapan' => 'Preparation',
                default => 'NonExistentPhase',
            };
            $linimasaQuery->where('linimasa_event_frekuensis.input_phase', $mappedPhase);
        }

        return $linimasaQuery;
    }

    public function updatedActiveTab(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        // Get current user's employee ID
        $currentUserId = auth()->id();
        $currentEmployee = \App\Models\Employee::where('user_id', $currentUserId)->first();

        if (!$currentEmployee) {
            return $table
                ->query(LinimasaEventFrekuensi::query()->whereRaw('1 = 0'))
                ->emptyStateHeading('Anda tidak terdaftar sebagai employee')
                ->columns([]);
        }

        return $table
            ->query(fn() => EventInvolvementHelper::applyInvolvementScope(
                $this->getBaseLinimasaQuery($currentEmployee),
                $this->activeTab,
                $currentEmployee->id,
                'tanggalFrekuensi.tanggalPelaksanaanKegiatan'
            ))
            ->emptyStateHeading('Tidak ada keterlibatan dalam linimasa')
            ->emptyStateDescription('Anda belum ditugaskan dalam kegiatan linimasa manapun')
            ->columns([
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->wrap()
                    ->weight('semibold')
                    ->placeholder('-'),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->description(fn($record) => $record->tanggalFrekuensi?->nama_sub_kegiatan ?? null)
                    ->wrap()
                    ->weight('medium')
                    ->placeholder('-'),
                TextColumn::make('kepemilikan')
                    ->label('Kepemilikan')
                    ->getStateUsing(fn(LinimasaEventFrekuensi $record) => EventInvolvementHelper::isOwnEvent($record->tanggalFrekuensi, $currentEmployee->id) ? 'Event Sendiri' : 'Event Rekan')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Event Sendiri' => 'success',
                        'Event Rekan'   => 'gray',
                        default         => 'gray',
                    })
                    ->description(function (LinimasaEventFrekuensi $record) use ($currentEmployee) {
                        if (EventInvolvementHelper::isOwnEvent($record->tanggalFrekuensi, $currentEmployee->id)) {
                            return 'PIC Utama';
                        }
                        $picName = $record->tanggalFrekuensi?->tanggalPelaksanaanKegiatan?->employee?->nama;
                        return $picName ? "PIC: {$picName}" : 'Tugas Linimasa';
                    }),
                TextColumn::make('input_phase')
                    ->label('Fase')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Planning' => 'warning',
                        'Preparation' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'Planning' => 'Planning',
                        'Preparation' => 'Preparation',
                        default => $state,
                    })
                    ->placeholder('-'),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan linimasa')
                    ->wrap()
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }
                        return $state;
                    })
                    ->placeholder('-'),
                TextColumn::make('rencana_mulai')
                    ->label('Rencana')
                    ->getStateUsing(function (LinimasaEventFrekuensi $record) {
                        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';
                        return $formatDate($record->rencana_mulai) . ' - ' . $formatDate($record->rencana_selesai);
                    })
                    ->placeholder('-'),
                TextColumn::make('aktual_selesai')
                    ->label('Aktual Selesai')
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(function (LinimasaEventFrekuensi $record) {
                        if ((int)$record->status === 1 || !empty($record->aktual_selesai)) {
                            return 'Selesai';
                        }

                        $today = Carbon::today();
                        $rencanaMulai = $record->rencana_mulai ? Carbon::parse($record->rencana_mulai)->startOfDay() : null;
                        $rencanaSelesai = $record->rencana_selesai ? Carbon::parse($record->rencana_selesai)->endOfDay() : null;

                        if ($rencanaSelesai && $rencanaSelesai->isBefore($today)) {
                            return 'Terlambat';
                        } elseif ($rencanaMulai && $rencanaMulai->isAfter($today)) {
                            return 'Belum Mulai';
                        } else {
                            return 'Sedang Berjalan';
                        }
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'Selesai' => 'success',
                        'Terlambat' => 'danger',
                        'Belum Mulai' => 'gray',
                        'Sedang Berjalan' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja',
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan',
                    'kegiatan',
                ],
                optionalColumns: [
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja',
                ],
            ))
            ->filters([])
            ->recordActions([
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->url_file)
                    ->label('Lihat File')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->modalHeading('Preview Lampiran')
                    ->modalContent(fn($record): View => view('filament.components.attachment-preview', [
                        'url' => Storage::url($record->url_file),
                        'title' => $record->nama_kegiatan ?? 'Lampiran',
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_pdf')
                            ->label('Download PDF')
                            ->icon('heroicon-o-arrow-down-tray')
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
                Action::make('lihat_event')
                    ->label('Lihat Event')
                    ->icon('heroicon-m-eye')
                    ->color('primary')
                    ->url(function (LinimasaEventFrekuensi $record): ?string {
                        $frekuensi = $record->tanggalFrekuensi;
                        if (!$frekuensi) return null;

                        // Redirect based on phase
                        if ($record->input_phase === 'Planning') {
                            return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $frekuensi->id]);
                        } else {
                            return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-persiapan', ['record' => $frekuensi->id]);
                        }
                    })
            ]);
    }
}
