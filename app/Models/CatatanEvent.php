<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanEvent extends Model
{
    protected $fillable = [
        'catatan',
        'id_tanggal_pelaksanaan_kegiatan'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }
}
