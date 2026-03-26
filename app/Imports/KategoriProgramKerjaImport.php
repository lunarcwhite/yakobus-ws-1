<?php

namespace App\Imports;

use App\Models\KategoriProgramKerja;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KategoriProgramKerjaImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        DB::beginTransaction();

        try {
            $hasData = false;

            foreach ($collection as $row) {
                $namaKategori = $row['kategori_program_kerja'] ?? null;

                // Skip jika kolom kosong
                if (empty($namaKategori)) {
                    continue;
                }

                // Proses simpan per baris di dalam loop
                KategoriProgramKerja::firstOrCreate(
                    ['kategori_program_kerja' => $namaKategori], // Cari berdasarkan nama
                    ['kategori_program_kerja' => $namaKategori]  // Data yang diupdate/buat
                );

                $hasData = true;
            }

            if (!$hasData) {
                DB::rollBack();
                return;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
