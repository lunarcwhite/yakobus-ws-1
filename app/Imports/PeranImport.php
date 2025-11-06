<?php

namespace App\Imports;

use App\Models\Peran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class PeranImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {

        foreach ($collection as $row) {
            if (empty($row['peran'])) {
                continue;
            }

            Peran::updateOrCreate([
                'peran' => trim($row['peran']),
            ]);
        }
    }
}
