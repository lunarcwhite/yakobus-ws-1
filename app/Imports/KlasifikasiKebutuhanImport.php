<?php

namespace App\Imports;

use App\Models\KlasifikasiKebutuhan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KlasifikasiKebutuhanImport implements ToCollection, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $klasifikasiKebutuhan = $row['klasifikasi_kebutuhan'] ?? null;

            if (empty($klasifikasiKebutuhan) || is_null($klasifikasiKebutuhan)) {
                continue;
            }

            KlasifikasiKebutuhan::firstOrCreate([
                'klasifikasi_kebutuhan' => $klasifikasiKebutuhan,
            ]);

        }
    }
}
