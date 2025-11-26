<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias\Pages;

use App\Filament\Resources\DaftarSDMBukanPanitias\DaftarSDMBukanPanitiaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarSDMBukanPanitia;

class CreateDaftarSDMBukanPanitia extends CreateRecord
{
    protected static string $resource = DaftarSDMBukanPanitiaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // dd($data);

        $idProgram = $data['id_program_kerja'];

        $daftarSDMBukanPanitia = $data['daftarSDMBukanPanitia'] ?? [];
        // dd($daftarSDMBukanPanitia);
        foreach ($daftarSDMBukanPanitia as $item) {
            $item['id_program_kerja'] = $idProgram;
            try {
                DaftarSDMBukanPanitia::create($item);
            } catch (\Throwable $th) {
                dd($th->getMessage());
            }
        }

        return new DaftarSDMBukanPanitia;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
