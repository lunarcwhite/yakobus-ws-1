<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalPelaksanaanKegiatanDesain;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditTanggalPelaksanaanKegiatan extends EditRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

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

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
