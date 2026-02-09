<?php

namespace App\Imports;

use App\Models\PenjadwalanKategori;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KategoriBakuImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        foreach ($collection as $row) {
            if ($row->filter()->isEmpty()) {
                continue;
            }

            $id = $row['id'] ?? null;

            if (empty($id) || is_null($id)) {
                continue;
            }

            $kategori = $row['kategori'] ?? null;

            $color = $row['warna'] ?? null;

            $priority = $row['prioritas'] ?? null;

            PenjadwalanKategori::updateOrCreate(
                [
                    'id' => $id,
                ],
                [
                    'id' => $id,
                    'name' => $kategori,
                    'color' => $color,
                    'priority' => $priority,
                    'sifat_waktu' => $row['sifat_waktu'] ?? null,
                    'contoh_kegiatan' => $row['contoh_kegiatan'] ?? null
                ]
            );
        }
    }
}
