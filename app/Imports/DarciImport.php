<?php

namespace App\Imports;

use App\Models\Darci;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DarciImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {
            if (empty($row['darci'])) {
                continue;
            }

            Darci::updateOrCreate([
                'darci' => trim($row['darci']),
            ]);
        }
    }
}
