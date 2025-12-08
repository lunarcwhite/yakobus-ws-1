<?php

namespace App\Imports;

use App\Models\TujuanStrategis;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TujuanStrategisImport implements ToCollection, WithHeadingRow
{
    /**
     * @param Collection $collection
     */
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {

            $tujuan_strategis = $row['tujuan_strategis'] ?? null;

            if (empty($tujuan_strategis) || is_null($tujuan_strategis)) {
                continue;
            }

            TujuanStrategis::firstOrCreate([
                'tujuan_strategis' => $tujuan_strategis,
            ]);
        }
    }
}
