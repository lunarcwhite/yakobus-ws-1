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
        'is_active',
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function panitiaEvent()
    {
        return $this->hasMany(PanitiaEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarMateri()
    {
        return $this->hasMany(DaftarMateriEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarSdmNonPanitia()
    {
        return $this->hasMany(DaftarSDMEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function kebutuhanEvent()
    {
        return $this->hasMany(KebutuhanEventFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function rundownEvent()
    {
        return $this->hasMany(RundownEventFrekuensi::class, 'id_tgl_frekuensi');
    }
}
