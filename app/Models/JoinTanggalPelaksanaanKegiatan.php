<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JoinTanggalPelaksanaanKegiatan extends Model
{
    protected $fillable = [
        'id_event_1',
        'id_event_2',
        'nama_kegiatan',
        'keterangan'
    ];

    public function event1()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_event_1', 'id');
    }

    public function event2()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_event_2', 'id');
    }
}
