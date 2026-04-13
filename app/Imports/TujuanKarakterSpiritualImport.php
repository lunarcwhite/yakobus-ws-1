<?php

namespace App\Imports;

use App\Models\TujuanKarakterSpiritual;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TujuanKarakterSpiritualImport implements ToCollection, WithHeadingRow
{
    /**
     * @param Collection $collection
     */
    public function collection(Collection $collection)
    {
        DB::beginTransaction();

        try {
            $hasData = false;

            foreach ($collection as $row) {
                $tujuan = $row['tujuan'] ?? null;

                // Skip jika kolom kosong
                if (empty($tujuan)) {
                    continue;
                }

                // Proses simpan per baris di dalam loop
                TujuanKarakterSpiritual::firstOrCreate(
                    ['tujuan' => $tujuan], // Cari berdasarkan nama
                    ['tujuan' => $tujuan]  // Data yang diupdate/buat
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
