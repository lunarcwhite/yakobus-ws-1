<?php

namespace App\Filament\Pages\MonitoringKeterlibatan;

use App\Models\LinimasaEventFrekuensi;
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
use Filament\Notifications\Notification;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class KeterlibatanLinimasaTable extends Component implements HasTable, HasActions, HasSchemas
{
    use InteractsWithTable;
    use InteractsWithActions;
    use InteractsWithSchemas;

    public function render()
    {
        return view('filament.pages.monitoring-keterlibatan.keterlibatan-linimasa-table');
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
                ->query(LinimasaEventFrekuensi::query()->whereRaw('1 = 0'))
                ->emptyStateHeading('Anda tidak terdaftar sebagai employee')
                ->columns([]);
        }

        // Query linimasa where current user is responsible
        $linimasaQuery = LinimasaEventFrekuensi::query()
            ->where('linimasa_event_frekuensis.id_employee', $currentEmployee->id)
            ->with([
                'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja',
                'tanggalFrekuensi.tanggalPelaksanaanKegiatan.employee',
                'employee',
            ])
            ->whereHas('tanggalFrekuensi')
            ->join('tanggal_frekuensi_pelaksanaan_projects', 'linimasa_event_frekuensis.id_tgl_frekuensi', '=', 'tanggal_frekuensi_pelaksanaan_projects.id')
            ->orderBy('tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai', 'asc')
            ->orderBy('linimasa_event_frekuensis.rencana_mulai', 'asc')
            ->select('linimasa_event_frekuensis.*');

        return $table
            ->query($linimasaQuery)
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
                TextColumn::make('input_phase')
                    ->label('Fase')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Planning' => 'warning',
                        'Preparation' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'Planning' => 'Perencanaan',
                        'Preparation' => 'Persiapan',
                        default => $state,
                    })
                    ->placeholder('-'),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan')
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
            ->filters([
                SelectFilter::make('input_phase')
                    ->label('Fase')
                    ->options([
                        'Planning' => 'Perencanaan',
                        'Preparation' => 'Persiapan',
                        'Implementation and Monitoring' => 'Implementation and Monitoring',
                        'Reporting and Evaluation' => 'Reporting and Evaluation',
                    ])
                    ->placeholder('Semua Fase'),
                SelectFilter::make('id_organization')
                    ->label('Unit/Divisi')
                    ->options(function () {
                        $currentUserId = auth()->id();
                        $currentEmployee = \App\Models\Employee::where('user_id', $currentUserId)->first();

                        if (!$currentEmployee) {
                            return [];
                        }

                        // Get organizations where user is involved in linimasa
                        return \App\Models\Organization::query()
                            ->whereHas('programKerja.tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja', function ($q) use ($currentEmployee) {
                                $q->where('id_employee', $currentEmployee->id);
                            })
                            ->pluck('nama_organization', 'id')
                            ->toArray();
                    })
                    ->placeholder('Semua Unit/Divisi')
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            return $query->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja', function (Builder $q) use ($data) {
                                $q->where('id_organization', $data['value']);
                            });
                        }
                        return $query;
                    }),
            ])
            ->recordActions([
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->url_file)
                    ->label('Lihat File')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->modalHeading('Preview PDF')
                    ->modalContent(fn($record): View => view('filament.components.pdf-preview', [
                        'url' => Storage::url($record->url_file),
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
