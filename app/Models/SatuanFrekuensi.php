<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatuanFrekuensi extends Model
{
    protected $table = 'satuan_frekuensis';

    protected $fillable = [
        'satuan_frekuensi',
    ];

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, 'id_satuan_frekuensi');
    }

    public function pengajuanHonor()
    {
        return $this->hasMany(PengajuanHonor::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the comments for the SatuanFrekuensi
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_satuan_frekuensi', 'id');
    }

    public function kategoriItemAnggaran()
    {
        return $this->hasMany(KategoriItemAnggaran::class, 'id_satuan_frekuensi', 'id');
    }
}
