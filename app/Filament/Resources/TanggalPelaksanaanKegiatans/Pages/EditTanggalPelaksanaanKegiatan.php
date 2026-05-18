<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusFrekuensi;
use App\Filament\Helpers\EventPlanningHelper;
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

class EditTanggalPelaksanaanKegiatan extends EditRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    public bool $ignoreConflicts = false;

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalWidth('2xl')
            ->modalDescription(fn(array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->modalCancelActionLabel('Ubah Data')
            ->color('warning')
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
        // Cek konflik jadwal terlebih dahulu (sebelum proses desain)
        if (!$this->ignoreConflicts) {
            $record = $this->getRecord();
            $formState = $this->form->getRawState();
            $message = EventPlanningHelper::checkScheduleConflictFromFormState($formState, $record);
            if ($message) {
                $this->mountAction('openConflictConfirmation', ['message' => $message]);
                throw new Halt;
            }
        }

        $record = $this->getRecord();
        $idTglEvent = $record->id;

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
            $frekuensis = $record->tanggalFrekuensiPelaksanaanProject;

            foreach ($frekuensis as $frekuensi) {
                // 2. FIX: Tambahkan () pada sasaranPeserta agar menjadi query builder
                $frekuensi->sasaranPeserta()->createMany($peserta);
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
                $firstFrekuensi->sasaranPeserta()->createMany($peserta);
            }

            OccuranceDatesProjectJob::dispatch($record);
        }

        // 5. Linimasa program kerja logic
        if ($record->id_employee) {
            app(CreateUserForEmployee::class)->execute($record->id_employee, true);

            $record->linimasaProgramKerja()
                ->where('kegiatan', "Menentukan PIC Event")
                ->update([
                    'aktual_selesai' => now(),
                    'status' => 1
                ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
