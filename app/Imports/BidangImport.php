<?php

namespace App\Imports;

use App\Models\Bidang;
use App\Models\Organization;
use App\Models\TahunPelajaran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BidangImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {

        foreach ($collection as $row) {
            $kode = $row['kode_bidang'] ?? null;
            $nama_bidang = $row['nama_bidang'] ?? null;
            $unit = $row['id_unit'] ?? null;
            $tahun_pelajaran = $row['id_tahun_pelajaran'] ?? null;

            if (! $kode || ! $nama_bidang) {
                continue;
            }

            $unitModel = $unit ? Organization::where('nama_organization', $unit)->first() : null;
            if (! $unitModel) {

                continue;
            }
            $unitId = $unitModel->id;

            $tahunModel = $tahun_pelajaran ? TahunPelajaran::where('tahun_pelajaran', $tahun_pelajaran)->first() : null;
            if (! $tahunModel) {

                continue;
            }
            $tahunPelajaranId = $tahunModel->id;

            Bidang::updateOrCreate(
                ['kode_bidang' => $kode],
                [
                    'id_unit' => $unitId,
                    'tahun_pelajaran_id' => $tahunPelajaranId,
                    'nama_bidang' => $nama_bidang,
                ]
            );
        }
    }
}
