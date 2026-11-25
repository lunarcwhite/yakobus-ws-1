<?php

namespace App\Filament\Widgets\Monitoring;

use App\Models\PanitiaEventFrekuensi;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Utils\Event\EventInvolvementHelper;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class KeterlibatanPanitiaTableWidget extends TableWidget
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

        $baseQuery = $this->getBasePanitiaQuery($currentEmployee);

        return EventInvolvementHelper::getInvolvementCounts(
            $baseQuery,
            $currentEmployee->id,
            'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan'
        );
    }

    protected function getBasePanitiaQuery($currentEmployee)
    {
        $panitiaQuery = PanitiaEventFrekuensi::query()
            ->whereHas('aktorPanitiaProgramKerja', function ($q) use ($currentEmployee) {
                $q->where('id_employee', $currentEmployee->id);
            })
            ->with([
                'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.aktor',
                'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.employee',
                'peranPanitia',
                'aktorPanitiaProgramKerja' => function ($q) use ($currentEmployee) {
                    $q->where('id_employee', $currentEmployee->id);
                }
            ])
            ->whereHas('tanggalPelaksanaanKegiatanFrekuensi')
            ->join('tanggal_frekuensi_pelaksanaan_projects', 'panitia_event_frekuensis.id_tgl_frekuensi', '=', 'tanggal_frekuensi_pelaksanaan_projects.id')
            ->orderBy('tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai', 'asc')
            ->select('panitia_event_frekuensis.*');

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;
        if ($tahunPelajaran) {
            $panitiaQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($tahunPelajaran) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $tahunPelajaran);
                });
        }

        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize($this->filters['id_organization'] ?? null);
        if ($orgIds !== null) {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($orgIds) {
                $q->whereIn('id_organization', $orgIds);
            });
        }

        $eventFilter = $this->filters['event_filter'] ?? 'recent_10';
        $statusSelesai = $this->filters['status_selesai'] ?? 'all';

        if ($statusSelesai === 'belum_selesai' || $eventFilter === 'incomplete') {
            $panitiaQuery->whereNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
        } elseif ($statusSelesai === 'selesai' || $eventFilter === 'completed') {
            $panitiaQuery->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.lpj_submitted_at');
        }

        if ($eventFilter === 'recent_10') {
            $panitiaQuery->limit(10);
        } elseif ($eventFilter === 'recent_20') {
            $panitiaQuery->limit(20);
        }

        $faseFilter = $this->filters['fase_filter'] ?? null;
        if ($faseFilter === 'Desain') {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', '!=', StatusApproval::DIAPPROVE_PLH);
            });
        } elseif ($faseFilter === 'Perencanaan') {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
            ->where(function ($q) {
                $q->whereNull('tanggal_frekuensi_pelaksanaan_projects.status_perencanaan')
                  ->orWhere('tanggal_frekuensi_pelaksanaan_projects.status_perencanaan', '!=', StatusPerencanaan::APPROVED);
            });
        } elseif ($faseFilter === 'Persiapan') {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
            ->where('tanggal_frekuensi_pelaksanaan_projects.status_perencanaan', StatusPerencanaan::APPROVED)
            ->where(function ($q) {
                $q->whereNull('tanggal_frekuensi_pelaksanaan_projects.status_persiapan')
                  ->whereHas('tanggalPelaksanaanKegiatanFrekuensi.linimasaProgramKerja', function ($l) {
                      $l->where('input_phase', 'Preparation')
                        ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                  });
            });
        } elseif ($faseFilter === 'Pelaksanaan') {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
            ->where('tanggal_frekuensi_pelaksanaan_projects.status_perencanaan', StatusPerencanaan::APPROVED)
            ->where(function ($q) {
                $q->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.status_persiapan')
                  ->orWhereDoesntHave('tanggalPelaksanaanKegiatanFrekuensi.linimasaProgramKerja', function ($l) {
                      $l->where('input_phase', 'Preparation')
                        ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                  });
            })
            ->where(function ($q) {
                $q->whereNull('tanggal_frekuensi_pelaksanaan_projects.tanggal_selesai')
                  ->orWhere('tanggal_frekuensi_pelaksanaan_projects.tanggal_selesai', '>=', Carbon::today());
            });
        } elseif ($faseFilter === 'Evaluasi') {
            $panitiaQuery->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            })
            ->where('tanggal_frekuensi_pelaksanaan_projects.status_perencanaan', StatusPerencanaan::APPROVED)
            ->where(function ($q) {
                $q->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.status_persiapan')
                  ->orWhereDoesntHave('tanggalPelaksanaanKegiatanFrekuensi.linimasaProgramKerja', function ($l) {
                      $l->where('input_phase', 'Preparation')
                        ->where(fn($sub) => $sub->where('status', '!=', 1)->orWhereNull('status'));
                  });
            })
            ->whereNotNull('tanggal_frekuensi_pelaksanaan_projects.tanggal_selesai')
            ->where('tanggal_frekuensi_pelaksanaan_projects.tanggal_selesai', '<', Carbon::today());
        }

        return $panitiaQuery;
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
                ->query(PanitiaEventFrekuensi::query()->whereRaw('1 = 0'))
                ->emptyStateHeading('Anda tidak terdaftar sebagai employee')
                ->columns([]);
        }

        return $table
            ->query(fn() => EventInvolvementHelper::applyInvolvementScope(
                $this->getBasePanitiaQuery($currentEmployee),
                $this->activeTab,
                $currentEmployee->id,
                'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan'
            ))
            ->emptyStateHeading('Tidak ada keterlibatan sebagai panitia')
            ->emptyStateDescription('Anda belum terlibat dalam event manapun sebagai panitia')
            ->columns([
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->wrap()
                    ->weight('semibold')
                    ->placeholder('-'),
                TextColumn::make('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->description(fn($record) => $record->tanggalPelaksanaanKegiatanFrekuensi?->nama_sub_kegiatan ?? null)
                    ->wrap()
                    ->weight('medium')
                    ->placeholder('-'),
                TextColumn::make('kepemilikan')
                    ->label('Kepemilikan')
                    ->getStateUsing(fn(PanitiaEventFrekuensi $record) => EventInvolvementHelper::isOwnEvent($record->tanggalPelaksanaanKegiatanFrekuensi, $currentEmployee->id) ? 'Event Sendiri' : 'Event Rekan')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Event Sendiri' => 'success',
                        'Event Rekan'   => 'gray',
                        default         => 'gray',
                    })
                    ->description(function (PanitiaEventFrekuensi $record) use ($currentEmployee) {
                        if (EventInvolvementHelper::isOwnEvent($record->tanggalPelaksanaanKegiatanFrekuensi, $currentEmployee->id)) {
                            return 'PIC Utama';
                        }
                        $picName = $record->tanggalPelaksanaanKegiatanFrekuensi?->tanggalPelaksanaanKegiatan?->employee?->nama;
                        return $picName ? "PIC: {$picName}" : 'Panitia';
                    }),
                TextColumn::make('peranPanitia.peran_panitia')
                    ->label('Peran Panitia')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),
                TextColumn::make('tugas')
                    ->label('Tugas')
                    ->wrap()
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }
                        return $state;
                    })
                    ->placeholder('-'),
                TextColumn::make('tanggalPelaksanaanKegiatanFrekuensi.tanggal_mulai')
                    ->label('Tanggal Pelaksanaan')
                    ->getStateUsing(function (PanitiaEventFrekuensi $record) {
                        $frekuensi = $record->tanggalPelaksanaanKegiatanFrekuensi;
                        if (!$frekuensi) return '-';

                        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';
                        return $formatDate($frekuensi->tanggal_mulai) . ' - ' . $formatDate($frekuensi->tanggal_selesai);
                    })
                    ->placeholder('-'),
                TextColumn::make('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC Event')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status Event')
                    ->badge()
                    ->getStateUsing(function (PanitiaEventFrekuensi $record) {
                        $frekuensi = $record->tanggalPelaksanaanKegiatanFrekuensi;
                        if (!$frekuensi) return 'Unknown';

                        $today = Carbon::today();
                        $tanggalMulai = $frekuensi->tanggal_mulai ? Carbon::parse($frekuensi->tanggal_mulai)->startOfDay() : null;
                        $tanggalSelesai = $frekuensi->tanggal_selesai ? Carbon::parse($frekuensi->tanggal_selesai)->endOfDay() : null;

                        if ($tanggalSelesai && $tanggalSelesai->isBefore($today)) {
                            return 'Selesai';
                        } elseif ($tanggalMulai && $tanggalMulai->isAfter($today)) {
                            return 'Akan Datang';
                        } else {
                            return 'Sedang Berjalan';
                        }
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'Selesai' => 'success',
                        'Akan Datang' => 'warning',
                        'Sedang Berjalan' => 'info',
                        default => 'gray',
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja',
                    'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan',
                    'peranPanitia.peran_panitia',
                    'tugas',
                    'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.employee.nama',
                ],
                optionalColumns: [
                    'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja',
                ],
            ))
            ->filters([
            ])
            ->recordActions([
                Action::make('lihat_event')
                    ->label('Lihat Event')
                    ->icon('heroicon-m-eye')
                    ->color('primary')
                    ->url(function (PanitiaEventFrekuensi $record): ?string {
                        $frekuensi = $record->tanggalPelaksanaanKegiatanFrekuensi;
                        if (!$frekuensi) return null;

                        return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-persiapan', ['record' => $frekuensi->id]);
                    })
            ]);
    }
}
