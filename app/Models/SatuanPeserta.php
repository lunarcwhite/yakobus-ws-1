<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatuanPeserta extends Model
{
    protected $table = 'satuan_peserta';

    protected $fillable = [
        'satuan_peserta',
    ];

    public function sasaranPesertaProgramKerja()
    {
        return $this->hasMany(SasaranPesertaProgramKerja::class, 'id_satuan_peserta');
    }

    public function sasaranPesertaEvent()
    {
        return $this->hasMany(SasaranPesertaEvent::class, 'id_satuan_peserta');
    }
}
