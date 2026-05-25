<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KebutuhanEvent extends Model
{
    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'penyedia_kebutuhan',
        'tanggal_mulai_dibutuhkan'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function rincianKebutuhanEvent()
    {
        return $this->hasMany(RincianKebutuhanEvent::class, 'id_kebutuhan_event');
    }
}
