<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarKebutuhan;

class CreateDaftarKebutuhan extends CreateRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // dd($data);

        $idProgram = $data['id_program_kerja'];

        $daftarKebutuhan = $data['daftarKebutuhan'] ?? [];
        // dd($daftarKebutuhan);
        foreach ($daftarKebutuhan as $item) {
            $item['id_program_kerja'] = $idProgram;
            try {
                $materi = DaftarKebutuhan::create($item);
            } catch (\Throwable $th) {
                dd($th->getMessage());
            }
        }

        return new DaftarKebutuhan;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
