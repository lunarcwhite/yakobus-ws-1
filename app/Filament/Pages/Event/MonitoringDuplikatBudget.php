<?php

namespace App\Filament\Pages\Event;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Models\UpdateAnggaranProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MonitoringDuplikatBudget extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.event.monitoring-duplikat-budget';

    protected static ?string $title = 'Monitoring Duplikat Budget';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return auth()->check() && auth()->user()->hasRole('SUPER_ADMIN');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url('/admin/monitoring-event'),
            PageHeaderActionGroup::make('Pemeliharaan', [
                Action::make('clean_all_duplicates')
                    ->label('Bersihkan Semua Duplikat Budget')
                    ->color('danger')
                    ->icon('heroicon-o-trash')
                    ->requiresConfirmation()
                    ->modalHeading('Bersihkan Semua Duplikat Budget?')
                    ->modalDescription('Tindakan ini akan memindai seluruh data duplikat budget pelaksanaan (update_anggaran_program_kerja) pada semua event, mempertahankan record pertama yang dibuat (ID terkecil), dan menghapus record duplikat lainnya.')
                    ->action(function () {
                        DB::transaction(function () {
                            // Cari kombinasi event & anggaran_proker yang terduplikasi
                            $duplicates = UpdateAnggaranProgramKerja::select('id_tgl_event', 'id_anggaran_program_kerja', DB::raw('MIN(id) as keep_id'))
                                ->whereNotNull('id_tgl_event')
                                ->whereNotNull('id_anggaran_program_kerja')
                                ->groupBy('id_tgl_event', 'id_anggaran_program_kerja')
                                ->havingRaw('COUNT(*) > 1')
                                ->get();

                            $deletedCount = 0;

                            foreach ($duplicates as $dup) {
                                $deleted = UpdateAnggaranProgramKerja::where('id_tgl_event', $dup->id_tgl_event)
                                    ->where('id_anggaran_program_kerja', $dup->id_anggaran_program_kerja)
                                    ->where('id', '!=', $dup->keep_id)
                                    ->delete();

                                $deletedCount += $deleted;
                            }

                            if ($deletedCount > 0) {
                                Notification::make()
                                    ->success()
                                    ->title('Berhasil Membersihkan Duplikat')
                                    ->body("Berhasil menghapus {$deletedCount} baris anggaran duplikat.")
                                    ->send();
                            } else {
                                Notification::make()
                                    ->info()
                                    ->title('Tidak Ada Duplikat')
                                    ->body('Tidak ditemukan data duplikat budget di database saat ini.')
                                    ->send();
                            }
                        });
                    }),
                Action::make('repair_null_events')
                    ->label('Perbaiki Budget Tanpa Event (NULL)')
                    ->color('warning')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->requiresConfirmation()
                    ->modalHeading('Perbaiki Data Budget Terputus?')
                    ->modalDescription('Sistem akan memindai seluruh data budget yang tidak memiliki referensi event (id_tgl_event NULL). Data tersebut akan dicocokkan kembali ke event aslinya atau dihapus jika data acuan desainnya sudah tidak ada.')
                    ->action(function () {
                        DB::transaction(function () {
                            $orphanBudgets = UpdateAnggaranProgramKerja::whereNull('id_tgl_event')->get();
                            $repairedCount = 0;
                            $deletedCount = 0;

                            foreach ($orphanBudgets as $updateBudget) {
                                $originalBudget = \App\Models\AnggaranProgramKerja::find($updateBudget->id_anggaran_program_kerja);

                                if ($originalBudget && $originalBudget->id_tanggal_pelaksanaan_kegiatan) {
                                    $updateBudget->update([
                                        'id_tgl_event' => $originalBudget->id_tanggal_pelaksanaan_kegiatan
                                    ]);
                                    $repairedCount++;
                                } else {
                                    $updateBudget->delete();
                                    $deletedCount++;
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title('Proses Cleansing Selesai')
                                ->body("Berhasil memperbaiki {$repairedCount} data budget terputus dan menghapus {$deletedCount} data sampah.")
                                ->send();
                        });
                    }),
            ]),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                UpdateAnggaranProgramKerja::query()
                    ->select('update_anggaran_program_kerja.*')
                    ->selectSub(function ($sub) {
                        $sub->selectRaw('count(*)')
                            ->from('update_anggaran_program_kerja as sub_u')
                            ->whereColumn('sub_u.id_tgl_event', 'update_anggaran_program_kerja.id_tgl_event')
                            ->whereColumn('sub_u.id_anggaran_program_kerja', 'update_anggaran_program_kerja.id_anggaran_program_kerja');
                    }, 'duplicate_count')
                    ->whereNotNull('id_tgl_event')
                    ->whereNotNull('id_anggaran_program_kerja')
                    ->having('duplicate_count', '>', 1)
                    ->with(['tanggalPelaksanaanKegiatan.programKerja', 'itemAnggaran'])
            )
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('itemAnggaran.nama_item_anggaran')
                    ->label('Item Budget')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('duplicate_count')
                    ->label('Jumlah Duplikat')
                    ->alignCenter()
                    ->badge()
                    ->color('danger'),
                TextColumn::make('harga_satuan')
                    ->label('Harga Satuan')
                    ->money('IDR', locale: 'id')
                    ->alignRight(),
                TextColumn::make('total_budget_line')
                    ->label('Total Budget')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
            ])
            ->recordActions([
                Action::make('clean_this_duplicate')
                    ->label('Bersihkan Duplikat Event Ini')
                    ->color('danger')
                    ->icon('heroicon-o-trash')
                    ->requiresConfirmation()
                    ->action(function (Model $record) {
                        DB::transaction(function () use ($record) {
                            $keepId = UpdateAnggaranProgramKerja::where('id_tgl_event', $record->id_tgl_event)
                                ->where('id_anggaran_program_kerja', $record->id_anggaran_program_kerja)
                                ->min('id');

                            if ($keepId) {
                                $deleted = UpdateAnggaranProgramKerja::where('id_tgl_event', $record->id_tgl_event)
                                    ->where('id_anggaran_program_kerja', $record->id_anggaran_program_kerja)
                                    ->where('id', '!=', $keepId)
                                    ->delete();

                                Notification::make()
                                    ->success()
                                    ->title('Berhasil Membersihkan')
                                    ->body("Berhasil menghapus {$deleted} duplikat untuk budget item ini.")
                                    ->send();
                            }
                        });
                    })
                    ->button()
            ])
            ->striped();
    }
}
