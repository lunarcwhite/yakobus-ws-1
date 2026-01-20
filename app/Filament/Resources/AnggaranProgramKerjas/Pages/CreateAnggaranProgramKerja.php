<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateAnggaranProgramKerja extends CreateRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected static ?string $title = 'Buat anggaran project';

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $idProgram = $data['id_program_kerja'];
            $items = $data['items'] ?? [];
            $recordsToInsert = [];

            foreach ($items as $item) {
                $idItemAnggaran = $item['id_item_anggaran'] ?? null;

                // Pastikan budgetLine ada dan merupakan array
                $budgetLines = $item['budgetLine'] ?? [];

                foreach ($budgetLines as $budgetLine) {
                    $recordsToInsert[] = [
                        'id_program_kerja'    => $idProgram,
                        'id_item_anggaran'    => $idItemAnggaran,
                        'keterangan'          => $budgetLine['keterangan'] ?? null,
                        'q1_kuantitas'        => $budgetLine['q1_kuantitas'] ?? 0,
                        'id_satuan_kuantitas' => $budgetLine['id_satuan_kuantitas'] ?? null,
                        'q2_frekuensi'        => $budgetLine['q2_frekuensi'] ?? 0,
                        'id_satuan_frekuensi' => $budgetLine['id_satuan_frekuensi'] ?? null,
                        'q3_volume'           => $budgetLine['q3_volume'] ?? 0,
                        'id_satuan_volume'    => $budgetLine['id_satuan_volume'] ?? null,
                        'harga_satuan'        => $budgetLine['harga_satuan'] ?? 0,
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ];
                }
            }

            if (!empty($recordsToInsert)) {
                AnggaranProgramKerja::insert($recordsToInsert);
            }

            return AnggaranProgramKerja::where('id_program_kerja', $idProgram)->first() ?? new AnggaranProgramKerja;
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
