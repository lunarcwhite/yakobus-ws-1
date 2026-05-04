<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TujuanEvent extends Model
{
    protected $fillable = [
        'tujuan_event',
        'id_tanggal_pelaksanaan_kegiatan',
        'target'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }
}
