<?php

namespace App\Imports;

use App\Models\KategoriOutcome;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KategoriOutcomeImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {
            $kategori_outcome = $row['kategori_outcome'] ?? null;

            if ($kategori_outcome) {
                KategoriOutcome::updateOrCreate(
                    ['kategori_outcome' => $kategori_outcome],
                    [
                        'id_statis' => $row['id_statis'] ?? null,
                        'id_pj_categories' => $row['id_pj_categories'] ?? null
                    ]
                );
            }
        }
    }
}
