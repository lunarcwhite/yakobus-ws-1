<?php

namespace App\Imports;

use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ItemAnggaranImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {

        foreach ($collection as $index => $row) {
            try {

                $kode_item_anggaran = trim($row['kode_item_anggaran'] ?? '') ?: null;
                $kode_kategori_item_anggaran = trim($row['kode_kategori_item_anggaran'] ?? '') ?: null;
                $nama_item_anggaran = trim($row['nama_item_anggaran'] ?? '') ?: null;
                $besaran = is_numeric($row['besaran'] ?? null) ? (float) $row['besaran'] : null;
                $satuan = trim($row['satuan'] ?? '') ?: null;
                $keterangan = trim($row['keterangan'] ?? '') ?: null;

                if (! $kode_item_anggaran || ! $kode_kategori_item_anggaran || ! $nama_item_anggaran) {
                    Log::warning("Skipping row {$index}: Missing required fields.", [
                        'row' => $row->toArray(),
                    ]);

                    continue;
                }

                $kategoriAnggaran = KategoriItemAnggaran::where('kode_kategori_item_anggaran', $kode_kategori_item_anggaran)->first();

                if (! $kategoriAnggaran) {
                    Log::warning("Skipping row {$index}: Kategori with kode '{$kode_kategori_item_anggaran}' not found.", [
                        'row' => $row->toArray(),
                    ]);

                    continue;
                }

                ItemAnggaran::updateOrCreate(
                    ['kode_item_anggaran' => $kode_item_anggaran],
                    [
                        'kategori_item_anggaran_id' => $kategoriAnggaran->id,
                        'kode_kategori_item_anggaran' => $kode_kategori_item_anggaran,
                        'nama_item_anggaran' => $nama_item_anggaran,
                        'besaran' => $besaran,
                        'satuan' => $satuan,
                        'keterangan' => $keterangan,
                    ]
                );
            } catch (\Throwable $e) {
                Log::error("Error importing row {$index}: {$e->getMessage()}", [
                    'row' => $row->toArray(),
                    'trace' => $e->getTraceAsString(),
                ]);

                continue;
            }
        }
    }
}
