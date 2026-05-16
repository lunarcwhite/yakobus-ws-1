<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownEventFrekuensi extends Model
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
        'id_tgl_frekuensi'
    ];

    public function tanggalPelaksanaanKegiatanFrekuensi()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }

    public function daftarMateri()
    {
        return $this->belongsTo(DaftarMateriEventFrekuensi::class, 'id_daftar_materi');
    }
}
