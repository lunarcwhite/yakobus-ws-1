<?php

namespace App\Imports;

use App\Models\Jenjang;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class JenjangImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $jenjang = $row['jenjang'] ?? null;

            if (empty($jenjang) || is_null($jenjang)) {
                continue;
            }

            Jenjang::firstOrCreate([
                'jenjang' => $jenjang,
            ]);

        }
    }
}
