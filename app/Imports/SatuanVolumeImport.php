<?php

namespace App\Imports;

use App\Models\SatuanVolume;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SatuanVolumeImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $satuan_volume = $row['satuan_volume'] ?? null;

            if (empty($satuan_volume) || is_null($satuan_volume)) {
                continue;
            }

            SatuanVolume::firstOrCreate([
                'satuan_volume' => $satuan_volume,
            ]);

        }
    }
}
