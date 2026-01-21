<?php

namespace App\Imports;

use App\Models\KategoriItemAnggaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KategoriItemAnggaranImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $index => $row) {
            // 1. Ambil dan bersihkan data
            $nama = trim($row['nama_kategori_item_anggaran'] ?? '');

            // 2. Skip jika baris atau kolom nama kosong
            if (empty($nama)) {
                continue;
            }

            try {
                // 3. Gunakan firstOrCreate (lebih tepat karena field pencarian & input sama)
                // Memperbaiki typo $$nama menjadi $nama
                KategoriItemAnggaran::firstOrCreate([
                    'nama_kategori_item_anggaran' => $nama
                ]);
            } catch (\Throwable $e) {
                // 4. Log error dengan context yang lebih rapi
                Log::error("Gagal impor Kategori pada baris ke-{$index}", [
                    'row_data' => $row->toArray(),
                    'message'  => $e->getMessage(),
                ]);
            }
        }
    }
}
