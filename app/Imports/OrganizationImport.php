<?php

namespace App\Imports;

use App\Models\Organization;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class OrganizationImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {
            $nama = $row['nama_organization'] ?? null;

            if ($nama) {
                Organization::updateOrCreate([
                    'nama_organization' => $nama,
                ]);
            }
        }

    }
}
