<?php

namespace App\Imports;

use App\Models\KategoriProgramKerja;
use App\Models\ProgramKerja;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AddKategoriProgramKerjaImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        // 1. Ambil semua kategori yang ada di database dan simpan ke dalam array (Cache)
        // Format: ['Nama Kategori' => ID]
        $kategoriMap = KategoriProgramKerja::pluck('id', 'kategori_program_kerja')->toArray();

        DB::beginTransaction();

        try {
            $hasData = false;

            foreach ($collection as $row) {
                $namaKategori = $row['kategori_program_kerja'] ?? null;
                $namaProgram = $row['nama_program_kerja'] ?? null;

                // Skip jika kolom kosong
                if (empty($namaKategori) || empty($namaProgram)) {
                    continue;
                }

                // 2. Cek ID Kategori dari array (tanpa query ke DB lagi)
                $idKategori = $kategoriMap[$namaKategori] ?? null;

                // Jika kategori tidak ditemukan di DB, skip baris ini
                if (!$idKategori) {
                    continue;
                }

                // 3. Update Program Kerja
                ProgramKerja::where('nama_program_kerja', $namaProgram)
                    ->update([
                        'id_kategori_program_kerja' => $idKategori
                    ]);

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
