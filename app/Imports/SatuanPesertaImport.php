<?php

namespace App\Imports;

use App\Models\SatuanPeserta;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SatuanPesertaImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $satuan_peserta = $row['satuan_peserta'] ?? null;

            if (empty($satuan_peserta) || is_null($satuan_peserta)) {
                continue;
            }

            SatuanPeserta::firstOrCreate([
                'satuan_peserta' => $satuan_peserta,
            ]);

        }
    }
}
