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
            $nama_organization_full = $row['nama_organization_full'] ?? null;
            $anggaran_organization = $row['anggaran_organization'] ?? null;
            $jumlah_siswa = $row['jumlah_siswa'] ?? null;
            $anggaran_per_siswa = $row['anggaran_per_siswa'] ?? null;

            if ($nama) {
                Organization::updateOrCreate(
                    // Argument 1: The unique attributes to search for
                    ['nama_organization' => $nama],

                    // Argument 2: The values to update or insert
                    [
                        'anggaran_organization' => $anggaran_organization,
                        'jumlah_siswa' => $jumlah_siswa,
                        'anggaran_per_siswa' => $anggaran_per_siswa,
                        'nama_organization_full' => $nama_organization_full,
                        'kategori' => $row['kategori']
                    ]
                );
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
