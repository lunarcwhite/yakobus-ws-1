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
        // Ambil semua kategori sekali saja untuk menghemat query ke database (Performance Optimization)
        $categories = KategoriItemAnggaran::pluck('id', 'nama_kategori_item_anggaran')->toArray();

        foreach ($collection as $index => $row) {
            try {
                // 1. Ekstraksi dan Pembersihan Data
                $nama      = trim($row['nama_item_anggaran'] ?? '');
                $satuan    = trim($row['satuan_item_anggaran'] ?? '');
                $kategori  = trim($row['kategori_item_anggaran'] ?? '');

                // 2. Validasi Kolom Wajib
                if (empty($nama) || empty($satuan)) {
                    Log::warning("Baris {$index} dilewati: Nama atau Satuan kosong.");
                    continue;
                }

                // 3. Cari ID Kategori dari Array
                $kategoriId = $categories[$kategori] ?? null;

                if (!$kategoriId) {
                    Log::warning("Baris {$index} dilewati: Kategori '{$kategori}' tidak ditemukan.");
                    continue;
                }

                // 4. Mapping Data
                $data = [
                    'kategori_item_anggaran_id' => $kategoriId,
                    'satuan_item_anggaran'      => $satuan,
                    'volume_durasi'             => $row['volume_durasi'] ?? null,
                    'satuan_durasi'             => trim($row['satuan_durasi'] ?? '') ?: null,
                    'budget_item_anggaran'      => is_numeric($row['budget_item_anggaran'] ?? null) ? (float) $row['budget_item_anggaran'] : 0,
                    'isEditable'                => strtolower(trim($row['is_editable'] ?? '')) === 'yes',
                    'keterangan'                => trim($row['keterangan'] ?? '') ?: null,
                ];

                // 5. Eksekusi Simpan/Update
                ItemAnggaran::updateOrCreate(
                    ['nama_item_anggaran' => $nama],
                    $data
                );
            } catch (\Throwable $e) {
                Log::error("Error pada baris {$index}: " . $e->getMessage(), [
                    'row' => $row->toArray()
                ]);
            }
        }
    }
}
