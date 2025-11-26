<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\PanitiaProgramKerja;

class CreatePanitiaProgramKerja extends CreateRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // dd($data);

        $idProgram = $data['id_program_kerja'];

        $panitiaProgramKerja = $data['panitiaProgramKerja'] ?? [];

        foreach ($panitiaProgramKerja as $item) {
            // dd($item['tugasPanitiaProgramKerja']);
            try {
                $panitia = PanitiaProgramKerja::create([
                    'id_program_kerja' => $idProgram,
                    'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                ]);
            } catch (\Throwable $th) {
                dd($th->getMessage());
            }

            foreach ($item['aktorPanitiaProgramKerja'] as $aktor) {
                try {
                    $panitia->aktorPanitiaProgramKerja()->create([
                        'id_employee' => $aktor['id_employee'] ?? null,
                    ]);
                } catch (\Throwable $th) {
                    dd($th->getMessage());
                }
            }

            foreach ($item['tugasPanitiaProgramKerja'] as $tugas) {
                try {
                    $panitia->tugasPanitiaProgramKerja()->create([
                        'tugas' => $tugas['tugas'] ?? null,
                        'tools' => $tugas['tools'] ?? null,
                    ]);
                } catch (\Throwable $th) {
                    dd($th->getMessage());
                }
            }
        }

        return new PanitiaProgramKerja;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
