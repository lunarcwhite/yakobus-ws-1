<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
