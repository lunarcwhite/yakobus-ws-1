<?php

namespace App\Imports;

use App\Models\JabatanPanitia;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class JabatanPanitiaImport implements ToCollection, WithHeadingRow
{
    /**
    * @param Collection $collection
    */
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $jabatan = $row['jabatan'] ?? null;

            if (empty($jabatan) || is_null($jabatan)) {
                continue;
            }

            JabatanPanitia::firstOrCreate([
                'jabatan' => $jabatan,
            ]);

        }
    }
}
