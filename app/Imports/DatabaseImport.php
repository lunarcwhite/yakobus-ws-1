<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DatabaseImport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'kategori_item_anggaran' => new KategoriItemAnggaranImport,
            'item_anggaran' => new ItemAnggaranImport,
            'organization' => new OrganizationImport,
            'tahun_pelajaran' => new TahunPelajaranImport,
            'bidang' => new BidangImport,
            'kepala_unit' => new KepalaUnitImport,
            'darci' => new DarciImport,
            'peran' => new PeranImport,
            'user' => new UsersImport,
            'fase_aktifitas' => new FaseAktifitasImport,
            'satuan_kuantitas' => new SatuanKuantitasImport,
            'satuan_frekuensi' => new SatuanFrekuensiImport,
            'satuan_volume' => new SatuanVolumeImport,
            'satuan_peserta' => new SatuanPesertaImport,
            'jenjang' => new JenjangImport,
            'peran_panitia' => new PeranPanitiaImport,
            'klasifikasi_kebutuhan' => new KlasifikasiKebutuhanImport,
            'akun_kepala_unit' => new AkunKepalaUnitImport,
            'tujuan_strategis' => new TujuanStrategisImport,
            'kategori_penjadwalan' => new KategoriBakuImport,
            'kategori_outcome' => new KategoriOutcomeImport,
        ];
    }
}
