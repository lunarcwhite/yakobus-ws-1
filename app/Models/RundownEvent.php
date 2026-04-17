<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownEvent extends Model
{
    protected $fillable = [
        'tanggal',
        'sesi',
        'jam_mulai',
        'jam_selesai',
        'id_daftar_materi',
        'aktivitas',
        'PIC',
        'lokasi',
        'keterangan',
        'kelompok',
        'id_tanggal_pelaksanaan_kegiatan'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function daftarMateri()
    {
        return $this->belongsTo(DaftarMateri::class, 'id_daftar_materi');
    }
}
