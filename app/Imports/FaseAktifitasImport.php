<?php

namespace App\Imports;

use App\Models\FaseAktifitas;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class FaseAktifitasImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $fase = $row['fase'] ?? null;

            if (empty($fase) || is_null($fase)) {
                continue;
            }

            FaseAktifitas::firstOrCreate([
                'fase' => $fase,
            ]);

        }
    }
}
