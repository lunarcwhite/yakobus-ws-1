<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Pages;

use App\Filament\Resources\LinimasaProgramKerjas\LinimasaProgramKerjaResource;
use App\Models\LinimasaProgramKerja;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateLinimasaProgramKerja extends CreateRecord
{
    protected static string $resource = LinimasaProgramKerjaResource::class;

    protected ?int $programKerjaId = null;

    protected function handleRecordCreation(array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        $linimasaProgramKerja = $data['linimasaProgramKerja'] ?? [];

        // dd($linimasaProgramKerja);

        foreach ($linimasaProgramKerja as $item) {
            // dd($item);

            foreach ($item['daftarKegiatan'] as $kegiatan) {
                $kegiatan['id_aktivitas_kunci'] = $item['id_aktivitas_kunci'];
                // dd($kegiatan);
                try {
                    LinimasaProgramKerja::create($kegiatan);
                } catch (\Throwable $th) {
                    dd($th->getMessage());
                }
            }
        }

        return new LinimasaProgramKerja;
    }

    protected function getRedirectUrl(): string
    {
        // Ambil ID Program Kerja yang disimpan
        $programKerjaId = $this->programKerjaId;

        // Cek jika ID Program Kerja ditemukan
        if ($programKerjaId) {
            // Contoh 1: Redirect ke halaman Index (List) Resource DaftarMateri
            // dengan Query Parameter filter Program Kerja (Paling umum)
            $url = route('filament.admin.resources.perencanaan-program-kerjas.view', ['record' => $programKerjaId]);

            return $url;
        }

        // Default: Jika ID Program Kerja tidak ditemukan, kembali ke halaman Index Resource
        return $this->getResource()::getUrl('index');
    }
}
