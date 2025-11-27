<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarMateri;

class CreateDaftarMateri extends CreateRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // dd($data);

        $idProgram = $data['id_program_kerja'];

        $daftarMateri = $data['daftarMateri'] ?? [];
        // dd($daftarMateri);
        foreach ($daftarMateri as $item) {
            try {
                $materi = DaftarMateri::create([
                    'id_program_kerja' => $idProgram,
                    'materi' => $item['materi'] ?? null,
                    'tujuan' => $item['tujuan'] ?? null,
                    'keterangan' => $item['keterangan'] ?? null,
                ]);
            } catch (\Throwable $th) {
                dd($th->getMessage());
            }
        }

        return new DaftarMateri;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
