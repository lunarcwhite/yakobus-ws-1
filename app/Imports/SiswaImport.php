<?php

namespace App\Imports;

use App\Models\Employee;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SiswaImport implements ToCollection, WithHeadingRow
{
    /**
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            // Find or Create Organization (Unit)
            $unit = Organization::firstOrCreate([
                'nama_organization' => $row['unit']
            ]);

            // Find or Create Tahun Pelajaran
            $tahunPelajaran = TahunPelajaran::firstOrCreate([
                'tahun_pelajaran' => $row['tahun_ajaran']
            ]);

            // Find or Create Kelas (Tingkat)
            $tingkat = Kelas::firstOrCreate([
                'nama_kelas' => $row['tingkat'],
                'id_organization' => $unit->id,
            ]);

            // Find or Create Employee (Wali Kelas)
            $waliKelas = null;
            if (!empty($row['wali_kelas'])) {
                $waliKelas = Employee::firstOrCreate([
                    'nama' => $row['wali_kelas']
                ]);
            }

            // Find or Create Student (Siswa) - avoid duplication using NIS
            Siswa::updateOrCreate(
                [
                    'nis' => $row['nis'],
                    'nama_lengkap' => $row['nama_lengkap'],

                ],
                [
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'nama_rombongan_belajar' => $row['kelas'], // e.g., X-1
                    'id_organization' => $unit->id,
                    'id_kelas' => $tingkat->id,
                    'id_employee' => $waliKelas?->id,
                    'id_tahun_pelajaran' => $tahunPelajaran->id,
                ]
            );
        }
    }
}
