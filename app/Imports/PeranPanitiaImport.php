<?php

namespace App\Imports;

use App\Models\PeranPanitia;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class PeranPanitiaImport implements ToCollection, WithHeadingRow
{
    /**
    * @param Collection $collection
    */
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $peranPanitia = $row['peran_panitia'] ?? null;

            if (empty($peranPanitia) || is_null($peranPanitia)) {
                continue;
            }

            PeranPanitia::firstOrCreate([
                'peran_panitia' => $peranPanitia,
            ]);

        }
    }
}
