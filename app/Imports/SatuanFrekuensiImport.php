<?php

namespace App\Imports;

use App\Models\SatuanFrekuensi;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SatuanFrekuensiImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {

        foreach ($collection as $row) {
            if (empty($row['satuan_frekuensi'])) {
                continue;
            }

            SatuanFrekuensi::updateOrCreate([
                'satuan_frekuensi' => trim($row['satuan_frekuensi']),
            ]);
        }
    }
}
