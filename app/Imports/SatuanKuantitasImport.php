<?php

namespace App\Imports;

use App\Models\SatuanKuantitas;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SatuanKuantitasImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $satuan_kuantitas = $row['satuan_kuantitas'] ?? null;

            if (empty($satuan_kuantitas) || is_null($satuan_kuantitas)) {
                continue;
            }

            SatuanKuantitas::firstOrCreate([
                'satuan_kuantitas' => $satuan_kuantitas,
            ]);

        }
    }
}
