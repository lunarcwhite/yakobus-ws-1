<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KebutuhanEventFrekuensi extends Model
{
    protected $fillable = [
        'id_tgl_frekuensi',
        'penyedia_kebutuhan',
        'tanggal_mulai_dibutuhkan'
    ];

    public function tanggalPelaksanaanKegiatanFrekuensi()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }

    public function rincianKebutuhanEvent()
    {
        return $this->hasMany(RincianKebutuhanEventFrekuensi::class, 'id_kebutuhan_event');
    }
}
