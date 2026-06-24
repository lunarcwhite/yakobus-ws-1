<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AktorSdmEventFrekuensiPersiapan extends Model
{
    protected $table = 'aktor_sdm_event_frekuensi_persiapans';

    protected $fillable = [
        'id_daftar_sdm_frekuensi_persiapan',
        'nama',
        'sumber',
        'kehadiran',
    ];

    protected $casts = [
        'kehadiran' => 'boolean',
    ];

    public function sdmPersiapan()
    {
        return $this->belongsTo(DaftarSDMEventFrekuensiPersiapan::class, 'id_daftar_sdm_frekuensi_persiapan', 'id');
    }
}
