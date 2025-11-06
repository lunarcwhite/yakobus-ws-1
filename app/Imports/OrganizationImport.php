<?php

namespace App\Imports;

use App\Models\Organization;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Spatie\Permission\Models\Role;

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

                Role::firstOrCreate([
                    'name' => $nama,
                    'guard_name' => 'web', // or 'api' depending on your setup
                ]);
            }

        }

    }
}
