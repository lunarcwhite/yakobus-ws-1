<?php

namespace App\Imports;

use App\Models\TahunPelajaran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TahunPelajaranImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {
            $tahun_pelajaran = $row['tahun_pelajaran'] ?? null;

            if ($tahun_pelajaran) {
                TahunPelajaran::updateOrCreate([
                    'tahun_pelajaran' => $tahun_pelajaran,
                ]);
            }
        }
    }
}
