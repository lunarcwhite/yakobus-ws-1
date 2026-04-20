<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarSDMEventFrekuensi extends Model
{
    protected $table = 'daftar_sdm_event_frekuensis';

    protected $fillable = [
        'peran',
        'id_tgl_frekuensi',
        'tugas'
    ];

    public function tanggalFrekuensiPenjadwalanEvent()
    {
        return $this->belongsTo(TanggalFrekuensiPenjadwalanEvent::class, 'id_tgl_frekuensi', 'id');
    }

    public function aktorSdmBukanPanitia()
    {
        return $this->hasMany(AktorSdmEventFrekuensi::class, 'id_daftar_sdm_bukan_panitia', 'id');
    }
}
