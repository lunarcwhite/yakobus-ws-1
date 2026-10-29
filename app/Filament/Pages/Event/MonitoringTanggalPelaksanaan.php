<?php

namespace App\Filament\Pages\Event;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MonitoringTanggalPelaksanaan extends Page implements HasTable
{
    use InteractsWithTable;
    protected string $view = 'filament.pages.event.monitoring-tanggal-pelaksanaan';

    protected static ?string $title = 'List Tanggal Frekuensi Persiapan';

    protected static bool $shouldRegisterNavigation = false;

    public int $record;

    protected $queryString = [
        'record' => ['except' => ''],
    ];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url('/admin/monitoring-event'),
            Action::make('clean_duplicates')
                ->label('Bersihkan Duplikat Kosong')
                ->color('danger')
                ->icon('heroicon-o-trash')
                ->requiresConfirmation()
                ->modalHeading('Bersihkan Duplikat Kosong?')
                ->modalDescription('Tindakan ini akan mencari semua tanggal duplikat untuk event ini, mempertahankan record pertama (utama), dan menghapus record duplikat lain yang kosong (tidak memiliki data/relasi).')
                ->action(function () {
                    $eventId = $this->record;

                    \Illuminate\Support\Facades\DB::transaction(function () use ($eventId) {
                        // Cari tanggal_mulai yang memiliki duplikat untuk event ini
                        $duplicateDates = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                            ->select('tanggal_mulai')
                            ->groupBy('tanggal_mulai')
                            ->havingRaw('COUNT(*) > 1')
                            ->pluck('tanggal_mulai');

                        $deletedCount = 0;

                        foreach ($duplicateDates as $date) {
                            // Cari record utama (ID terkecil) untuk dipertahankan
                            $keepId = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                                ->where('tanggal_mulai', $date)
                                ->min('id');

                            if (!$keepId) {
                                continue;
                            }

                            // Ambil record duplikat lainnya (ID > keepId)
                            $duplicates = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                                ->where('tanggal_mulai', $date)
                                ->where('id', '>', $keepId)
                                ->withCount([
                                    'panitiaEvent',
                                    'daftarMateri',
                                    'daftarSdmNonPanitia',
                                    'kebutuhanEvent',
                                    'rundownTanggal',
                                    'sasaranPeserta',
                                    'pengajuanPencairanAnggaran',
                                ])
                                ->get();

                            foreach ($duplicates as $record) {
                                $hasRelations = ($record->panitia_event_count > 0) ||
                                                ($record->daftar_materi_count > 0) ||
                                                ($record->daftar_sdm_non_panitia_count > 0) ||
                                                ($record->kebutuhan_event_count > 0) ||
                                                ($record->rundown_tanggal_count > 0) ||
                                                ($record->sasaran_peserta_count > 0) ||
                                                ($record->pengajuan_pencairan_anggaran_count > 0);

                                if (!$hasRelations) {
                                    $record->delete();
                                    $deletedCount++;
                                }
                            }
                        }

                        if ($deletedCount > 0) {
                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Berhasil Membersihkan Duplikat')
                                ->body("Berhasil menghapus {$deletedCount} data duplikat yang kosong.")
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->info()
                                ->title('Tidak Ada Duplikat Kosong')
                                ->body('Semua data duplikat yang tersisa memiliki data penting atau tidak ditemukan data duplikat.')
                                ->send();
                        }
                    });
                })
        ];
    }

    public function table(Table $table): Table
    {
        $parentRecord = TanggalPelaksanaanKegiatan::find($this->record);
        return $table
            ->query(
                TanggalFrekuensiPelaksanaanProject::query()
                    // ->where('status_perencanaan', \App\Enums\StatusPerencanaan::APPROVED)
                    ->when($this->record, function (Builder $query) {
                        return $query->where('id_tanggal_pelaksanaan_kegiatan', $this->record);
                    })
                    ->select('tanggal_frekuensi_pelaksanaan_projects.*')
                    ->selectSub(function ($sub) {
                        $sub->selectRaw('count(*)')
                            ->from('tanggal_frekuensi_pelaksanaan_projects as sub_t')
                            ->whereColumn('sub_t.id_tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan')
                            ->whereColumn('sub_t.tanggal_mulai', 'tanggal_frekuensi_pelaksanaan_projects.tanggal_mulai');
                    }, 'same_date_count')
                    ->withCount([
                        'panitiaEvent',
                        'daftarMateri',
                        'daftarSdmNonPanitia',
                        'kebutuhanEvent',
                        'rundownTanggal',
                        'sasaranPeserta',
                    ])
            )
            ->columns([
                IconColumn::make('duplication_status')
                    ->label('Rekomendasi')
                    ->icons([
                        'heroicon-o-trash' => 'safe_to_delete',
                        'heroicon-o-exclamation-circle' => 'duplicate_with_relations',
                        'heroicon-o-check-circle' => 'normal',
                    ])
                    ->colors([
                        'danger' => 'safe_to_delete',
                        'warning' => 'duplicate_with_relations',
                        'success' => 'normal',
                    ])
                    ->state(function (Model $record) {
                        $isDuplicate = $record->same_date_count > 1;
                        if (!$isDuplicate) {
                            return 'normal';
                        }

                        $hasRelations = ($record->panitia_event_count > 0) ||
                            ($record->daftar_materi_count > 0) ||
                            ($record->daftar_sdm_non_panitia_count > 0) ||
                            ($record->kebutuhan_event_count > 0) ||
                            ($record->rundown_tanggal_count > 0) ||
                            ($record->sasaran_peserta_count > 0);

                        return $hasRelations ? 'duplicate_with_relations' : 'safe_to_delete';
                    })
                    ->tooltip(function (Model $record) {
                        $isDuplicate = $record->same_date_count > 1;
                        if (!$isDuplicate) {
                            return 'Normal';
                        }

                        $hasRelations = ($record->panitia_event_count > 0) ||
                            ($record->daftar_materi_count > 0) ||
                            ($record->daftar_sdm_non_panitia_count > 0) ||
                            ($record->kebutuhan_event_count > 0) ||
                            ($record->rundown_tanggal_count > 0) ||
                            ($record->sasaran_peserta_count > 0);

                        return $hasRelations
                            ? 'Duplikat (Punya data relasi)'
                            : 'Aman Dihapus (Duplikat & Kosong)';
                    }),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->description(fn($record) => $record->nama_sub_kegiatan ?? null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai Pelaksanaan')
                    ->alignCenter(),
                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai Pelaksanaan')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->boolean()
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan'],
            ))
            ->recordActions([
                DeleteAction::make(),
                Action::make('ubah_status')
                    ->label('Ubah Status')
                    ->requiresConfirmation()
                    ->color('info')

                    ->action(fn(Model $record) => $record->update(['is_active' => $record->is_active ? 0 : 1]))
                    ->button()
                    ->successNotificationTitle('Berhasil mengubah status')
                    ->failureNotificationTitle('Gagal mengubah status'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('tanggal_mulai', 'asc')
            ->striped();
    }
}
