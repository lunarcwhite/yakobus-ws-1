<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusFrekuensi;
use App\Utils\Event\EventPlanningHelper;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Jobs\OccuranceDatesProjectJob;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalPelaksanaanKegiatanDesain;
use App\Services\CreateUserForEmployee;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Placeholder;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;

class EditTanggalPelaksanaanKegiatan extends EditRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    public bool $ignoreConflicts = false;
    public array $currentConflicts = [];
    public bool $datesChanged = false;
    public bool $timesChanged = false;
    public ?int $originalQuartalId = null;
    public ?string $originalQuartalName = null;

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalWidth('3xl')
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->modalCancelActionLabel('Ubah Data')
            ->color('warning')
            ->schema([
                Select::make('filter_kategori')
                    ->label('Filter Kategori Konflik')
                    ->options([
                        'all' => 'Semua Kategori',
                        'event' => 'Event',
                        'activity' => 'Aktivitas',
                        'school_hours' => 'Jam Sekolah',
                        'holiday' => 'Hari Libur',
                        'foundation' => 'Hari Yayasan',
                    ])
                    ->default('all')
                    ->live(),
                TextEntry::make('conflict_detail')
                    ->hiddenLabel()
                    ->state(function (Get $get, $livewire) {
                        return new HtmlString(
                            \App\Utils\Event\EventScheduleConflictHelper::buildHtmlMessageFiltered(
                                $livewire->currentConflicts ?? [],
                                $get('filter_kategori') ?? 'all'
                            )
                        );
                    }),
            ])
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->save();
            });
    }

    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            $this->openConflictConfirmationAction()->hidden(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(function () {
                    $previousUrl = url()->previous();

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
        ];
    }

    protected function beforeSave(): void
    {
        @ini_set('max_execution_time', 180);
        @set_time_limit(180);

        // Cek konflik jadwal terlebih dahulu (sebelum proses desain)
        if (!$this->ignoreConflicts) {
            $record = $this->getRecord();
            $formState = $this->form->getRawState();
            $conflicts = \App\Utils\Event\EventScheduleConflictHelper::getRawConflictsFromFormState($formState, $record);

            $hasConflict = false;
            foreach ($conflicts as $cat => $items) {
                if (!empty($items)) {
                    $hasConflict = true;
                    break;
                }
            }

            if ($hasConflict) {
                $this->currentConflicts = $conflicts;
                $this->mountAction('openConflictConfirmation');
                throw new Halt;
            }
        }

        $record = $this->getRecord();
        $formState = $this->form->getRawState();
        $recordFrekuensiVal = $record->frekuensi instanceof StatusFrekuensi ? $record->frekuensi->value : $record->frekuensi;
        $formFrekuensiVal = isset($formState['frekuensi']) ? (int) $formState['frekuensi'] : null;

        $this->datesChanged =
            ($record->tanggal_mulai_kegiatan != ($formState['tanggal_mulai_kegiatan'] ?? null)) ||
            ($record->tanggal_selesai_kegiatan != ($formState['tanggal_selesai_kegiatan'] ?? null)) ||
            ($recordFrekuensiVal != $formFrekuensiVal) ||
            ((bool)$record->pelaksanaan_termasuk_hari_weekend != (bool)($formState['pelaksanaan_termasuk_hari_weekend'] ?? false));

        $this->timesChanged =
            ($record->jam_mulai != ($formState['jam_mulai'] ?? null)) ||
            ($record->jam_selesai != ($formState['jam_selesai'] ?? null));

        $idTglEvent = $record->id;

        // Catat kuartal asal sebelum diubah
        $origQ = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable::getQuartalForRecord($record);
        $this->originalQuartalId = $origQ?->id;
        $this->originalQuartalName = $origQ?->nama_quartal;

        // Pastikan tidak ada virtual cache yang tersimpan di Eloquent attributes
        $record->offsetUnset('cachedQuartal');
        $record->offsetUnset('isPlanningSelesaiCache');
        $record->offsetUnset('_memoizedTanggalTerdekat');

        // Load data relasi untuk diduplikasi
        $data = TanggalPelaksanaanKegiatan::where('id', $idTglEvent)
            ->with(['sasaranPeserta', 'biweeklyDates'])
            ->first();

        $cekAdaDesain = $record->tanggalPelaksanaanKegiatanDesain()->exists();

        // Jalankan jika desain belum ada dan data sumber ditemukan
        if (!$cekAdaDesain && $data) {
            DB::transaction(function () use ($record, $idTglEvent, $data) {

                // 1. Siapkan data atribut dari record utama
                $attributes = $record->toArray();
                $attributes['id_tgl_event'] = $idTglEvent;

                // 2. Buat Header Desain
                $desainEvent = TanggalPelaksanaanKegiatanDesain::create($attributes);

                // 3. Duplikasi Sasaran Peserta
                foreach ($data->sasaranPeserta ?? [] as $peserta) {
                    // Menggunakan toArray() untuk mengambil data mentah dari relasi
                    $desainEvent->sasaranPeserta()->create($peserta->toArray());
                }

                // 4. Duplikasi Biweekly Dates
                foreach ($data->biweeklyDates ?? [] as $biweekly) {
                    $desainEvent->biWeeklyDates()->create($biweekly->toArray());
                }
            });
        }
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        $isEventBerulang = in_array($record->frekuensi, [
            StatusFrekuensi::Bulanan,
            StatusFrekuensi::Bulan2,
            StatusFrekuensi::Kuartal,
        ]);

        // 1. FIX: Mapping data peserta agar ID (primary key) tidak ikut terbawa
        $peserta = $record->sasaranPeserta->map(function ($p) {
            return [
                'jumlah_peserta'    => $p->jumlah_peserta,
                'id_jenjang'        => $p->id_jenjang,
                'id_satuan_peserta' => $p->id_satuan_peserta,
            ];
        })->toArray();

        if ($isEventBerulang) {
            $frekuensiIds = $record->tanggalFrekuensiPelaksanaanProject()->pluck('id')->all();
            if (!empty($frekuensiIds)) {
                \App\Models\SasaranPesertaEventFrekuensi::whereIn('id_tgl_event_frekuensi', $frekuensiIds)->delete();
                if (!empty($peserta)) {
                    $insertData = [];
                    $now = now();
                    foreach ($frekuensiIds as $fId) {
                        foreach ($peserta as $p) {
                            $insertData[] = array_merge($p, [
                                'id_tgl_event_frekuensi' => $fId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }
                    foreach (array_chunk($insertData, 200) as $chunk) {
                        \App\Models\SasaranPesertaEventFrekuensi::insert($chunk);
                    }
                }
            }

            // Ambil data agregat dari relasi HANYA DENGAN 1 QUERY
            $agregat = $record->tanggalFrekuensiPelaksanaanProject()
                ->selectRaw('
                MIN(tanggal_mulai) as min_tanggal, 
                MAX(tanggal_selesai) as max_tanggal, 
                MIN(jam_mulai) as min_jam, 
                MAX(jam_selesai) as max_jam
            ')->first();

            // Pastikan relasi tidak kosong sebelum melakukan update
            if ($agregat && $agregat->min_tanggal) {

                // 3. OPTIMASI: Kumpulkan payload update agar database hanya di-hit 1x
                $updates = [];

                if ($record->tanggal_mulai_kegiatan != $agregat->min_tanggal) {
                    $updates['tanggal_mulai_kegiatan'] = $agregat->min_tanggal;
                }
                if ($record->tanggal_selesai_kegiatan != $agregat->max_tanggal) {
                    $updates['tanggal_selesai_kegiatan'] = $agregat->max_tanggal;
                }
                if ($record->jam_mulai != $agregat->min_jam) {
                    $updates['jam_mulai'] = $agregat->min_jam;
                }
                if ($record->jam_selesai != $agregat->max_jam) {
                    $updates['jam_selesai'] = $agregat->max_jam;
                }

                if (!empty($updates)) {
                    $record->updateQuietly($updates);
                }
            }
        } else {
            // 4. FIX: Tambahkan pemanggilan relasi sasaranPeserta() dan pengamanan jika first() null
            $firstFrekuensi = $record->tanggalFrekuensiPelaksanaanProject()->first();
            if ($firstFrekuensi) {
                $firstFrekuensi->sasaranPeserta()->delete();
                $firstFrekuensi->sasaranPeserta()->createMany($peserta);
            }

            $hasFrekuensi = $record->tanggalFrekuensiPelaksanaanProject()->exists();

            if ($this->datesChanged || !$hasFrekuensi) {
                OccuranceDatesProjectJob::dispatch($record)->afterCommit();
            } elseif ($this->timesChanged) {
                $record->tanggalFrekuensiPelaksanaanProject()->update([
                    'jam_mulai' => $record->jam_mulai,
                    'jam_selesai' => $record->jam_selesai,
                ]);
            }
        }

        // 5. Linimasa program kerja logic
        if ($record->id_employee) {
            app(CreateUserForEmployee::class)->execute($record->id_employee, true);

            // $record->linimasaProgramKerja()
            //     ->where('kegiatan', "Melengkapi data event (lokasi, output kunci, dll)")
            //     ->update([
            //         'aktual_selesai' => now(),
            //         'status' => 1
            //     ]);

            $record->tanggalFrekuensiPelaksanaanProject()
                ->where(function ($query) use ($record) {
                    $query->whereNull('id_employee')
                        ->orWhere('id_employee', '!=', $record->id_employee);
                })
                ->get()
                ->each(function ($frekuensi) use ($record) {
                    $frekuensi->update([
                        'id_employee' => $record->id_employee,
                    ]);
                });
        }

        if ($record->kegiatanOutputKunci()->exists()) {
            $record->linimasaProgramKerja()
                ->where('kegiatan', "Melengkapi data event (lokasi, output kunci, dll)")
                ->update([
                    'aktual_selesai' => now(),
                    'status' => 1
                ]);
        }



        if ($record->lokasi_kegiatan) {
            $record->tanggalFrekuensiPelaksanaanProject()->whereNull('lokasi_kegiatan')
                ->update([
                    'lokasi_kegiatan' => $record->lokasi_kegiatan
                ]);
        }

        // Notifikasi jika tanggal pelaksanaan berpindah kuartal
        $newQ = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable::getQuartalForRecord($record);
        if ($this->originalQuartalId !== ($newQ?->id)) {
            $oldName = $this->originalQuartalName ?? 'Belum Diatur';
            $newName = $newQ?->nama_quartal ?? 'Belum Diatur';
            \Filament\Notifications\Notification::make()
                ->title('Kuartal Event Berubah')
                ->body("Periode pelaksanaan event berpindah dari {$oldName} ke {$newName}.")
                ->info()
                ->send();
        }

        if ($this->datesChanged && !$isEventBerulang) {
            \Filament\Notifications\Notification::make()
                ->title('Pembaruan Jadwal Dimulai')
                ->body('Perubahan tanggal pelaksanaan event sedang disinkronisasikan ke seluruh jadwal frekuensi di belakang layar.')
                ->success()
                ->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
