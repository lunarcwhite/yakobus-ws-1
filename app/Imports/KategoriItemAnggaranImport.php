<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KategoriItemAnggaranImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {

        foreach ($collection as $row) {

            if ($row->filter()->isEmpty()) {
                continue;
            }

            $kode = $row['kode_kategori_item_anggaran'] ?? null;
            $nama = $row['nama_kategori_item_anggaran'] ?? null;
            $keterangan = $row['keterangan'] ?? null;

            if (blank($kode) || blank($nama)) {
                continue;
            }

            try {
                \App\Models\KategoriItemAnggaran::updateOrCreate(
                    ['kode_kategori_item_anggaran' => $kode],
                    [
                        'kode_kategori_item_anggaran' => $kode,
                        'nama_kategori_item_anggaran' => $nama,
                        'keterangan' => $keterangan,
                    ]
                );
            } catch (\Throwable $e) {

                Log::error('Failed importing row: '.json_encode($row->toArray()), [
                    'error' => $e->getMessage(),
                ]);

                continue;
            }
        }
    }
}
