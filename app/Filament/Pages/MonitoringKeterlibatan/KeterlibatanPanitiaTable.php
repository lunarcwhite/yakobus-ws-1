<?php

namespace App\Filament\Pages\MonitoringKeterlibatan;

use App\Models\PanitiaEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Carbon\Carbon;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class KeterlibatanPanitiaTable extends Component implements HasTable, HasActions, HasSchemas
{
    use InteractsWithTable;
    use InteractsWithActions;
    use InteractsWithSchemas;

    public function render()
    {
        return view('filament.pages.monitoring-keterlibatan.keterlibatan-panitia-table');
    }

    public function makeFilamentTranslatableContentDriver(): ?\Filament\Support\Contracts\TranslatableContentDriver
    {
        return null;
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

        // Query panitia where current user is involved
        $panitiaQuery = PanitiaEventFrekuensi::query()
            ->whereHas('aktorPanitiaProgramKerja', function ($q) use ($currentEmployee) {
                $q->where('id_employee', $currentEmployee->id);
            })
            ->with([
                'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja',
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

        return $table
            ->query($panitiaQuery)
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
                TextColumn::make('peranPanitia.peran_panitia')
                    ->label('Peran Panitia')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),
                TextColumn::make('tugas')
                    ->label('Tugas')
                    ->wrap()
                    ->limit(50)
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
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit/Divisi')
                    ->options(function () {
                        $currentUserId = auth()->id();
                        $currentEmployee = \App\Models\Employee::where('user_id', $currentUserId)->first();

                        if (!$currentEmployee) {
                            return [];
                        }

                        // Get organizations where user is involved as panitia
                        return \App\Models\Organization::query()
                            ->whereHas('programKerja.tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.panitiaEvent.aktorPanitiaProgramKerja', function ($q) use ($currentEmployee) {
                                $q->where('id_employee', $currentEmployee->id);
                            })
                            ->pluck('nama_organization', 'id')
                            ->toArray();
                    })
                    ->placeholder('Semua Unit/Divisi')
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            return $query->whereHas('tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function (Builder $q) use ($data) {
                                $q->where('id_organization', $data['value']);
                            });
                        }
                        return $query;
                    }),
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
