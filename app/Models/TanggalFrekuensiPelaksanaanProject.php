<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TanggalFrekuensiPelaksanaanProject extends Model
{
    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function panitiaEventFrekuensi()
    {
        return $this->hasMany(PanitiaEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }
}
