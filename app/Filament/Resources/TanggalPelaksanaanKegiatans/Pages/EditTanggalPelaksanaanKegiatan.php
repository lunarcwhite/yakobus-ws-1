<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalPelaksanaanKegiatanDesain;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditTanggalPelaksanaanKegiatan extends EditRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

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

        // 1. Ambil data agregat dari relasi
        $minTanggal = $record->tanggalFrekuensiPelaksanaanProject()->min('tanggal_mulai');
        $maxTanggal = $record->tanggalFrekuensiPelaksanaanProject()->max('tanggal_selesai');
        $minJam = $record->tanggalFrekuensiPelaksanaanProject()->max('jam_mulai');
        $maxJam = $record->tanggalFrekuensiPelaksanaanProject()->max('jam_selesai');


        // 2. Validasi: Cek apakah ada perubahan antara data di record saat ini dengan hasil agregat
        // Kita gunakan perbandingan tidak sama (!=) 
        if (
            $record->tanggal_mulai_kegiatan != $minTanggal ||
            $record->tanggal_selesai_kegiatan != $maxTanggal
        ) {
            // 3. Hanya update jika ada perbedaan
            $record->updateQuietly([
                'tanggal_mulai_kegiatan' => $minTanggal,
                'tanggal_selesai_kegiatan' => $maxTanggal
            ]);
        }

        if (
            $record->jam_mulai != $minJam ||
            $record->jam_selesai != $maxJam
        ) {
            // 3. Hanya update jika ada perbedaan
            $record->updateQuietly([
                'jam_mulai' => $minJam,
                'jam_selesai' => $maxJam
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
