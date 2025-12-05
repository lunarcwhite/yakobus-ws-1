<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarMateri;

class CreateDaftarMateri extends CreateRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected ?int $programKerjaId = null;

    protected function handleRecordCreation(array $data): Model
    {
        // dd($data);

        $idProgram = $data['id_program_kerja'];

        $this->programKerjaId = $idProgram;

        $outputKunci = $data['outputKunci'] ?? [];
        // dd($outputKunci);
        foreach ($outputKunci as $item) {
            // dd($item);
            foreach ($item['daftarMateri'] as $value) {
                try {
                    $materi = DaftarMateri::create([
                        'id_output_outcome' => $item['id_output_outcome'] ?? null,
                        'id_program_kerja' => $idProgram,
                        'materi' => $value['materi'] ?? null,
                        'tujuan' => $value['tujuan'] ?? null,
                        'keterangan' => $value['keterangan'] ?? null,
                    ]);
                } catch (\Throwable $th) {
                    dd($th->getMessage());
                }
            }
        }

        return new DaftarMateri;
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
