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

            }

        }

        $roles = [
            ['name' => 'UNIT', 'guard_name' => 'web'],
            ['name' => 'PLH', 'guard_name' => 'web'],
            ['name' => 'YAYASAN', 'guard_name' => 'web'],
            ['name' => 'KEUANGAN', 'guard_name' => 'web'],
            ['name' => 'KEPALA_UNIT', 'guard_name' => 'web'],
            ['name' => 'PIC', 'guard_name' => 'web'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate($role);
        }

    }
}
