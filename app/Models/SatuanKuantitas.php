<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SatuanKuantitas extends Model
{
    protected $table = 'satuan_kuantitas';

    protected $fillable = [
        'satuan_kuantitas',
    ];

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, 'id_satuan_kuantitas');
    }

    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_satuan_kuantitas', 'id');
    }

    /**
     * Get all of the comments for the SatuanKuantitas
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function daftarKebutuhan(): HasMany
    {
        return $this->hasMany(DaftarKebutuhan::class, 'id_satuan_kuantitas', 'id');
    }

    public function kategoriItemAnggaran()
    {
        return $this->hasMany(KategoriItemAnggaran::class, 'id_satuan_kuantitas', 'id');
    }
}
