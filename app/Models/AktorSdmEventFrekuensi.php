<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AktorSdmEventFrekuensi extends Model
{
    protected $fillable = [
        'nama',
        'sumber',
        'id_daftar_sdm_bukan_panitia'
    ];

    public function daftarSDMBukanPanitia()
    {
        return $this->belongsTo(DaftarSDMEventFrekuensi::class, 'id_daftar_sdm_bukan_panitia', 'id');
    }
}
