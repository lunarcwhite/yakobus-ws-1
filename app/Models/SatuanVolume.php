<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatuanVolume extends Model
{
    protected $table = 'satuan_volumes';

    protected $fillable = [
        'satuan_volume',
    ];

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, 'id_satuan_volume');
    }

    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_satuan_volume', 'id');
    }

    public function kategoriItemAnggaran()
    {
        return $this->hasMany(KategoriItemAnggaran::class, 'id_satuan_volume', 'id');
    }
}
