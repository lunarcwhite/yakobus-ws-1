<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownEventFrekuensi extends Model
{
    protected $table = 'rundown_event_frekuensis';

    protected $fillable = [
        'jam_mulai',
        'jam_selesai',
        'id_daftar_materi',
        'id_tanggal_rundown',
        'aktivitas',
        'PIC',
        'lokasi'
    ];

    public function rundownTanggal()
    {
        return $this->belongsTo(RundownTanggalFrekuensi::class, 'id_tanggal_rundown');
    }

    public function daftarMateri()
    {
        return $this->belongsTo(DaftarMateriEventFrekuensi::class, 'id_daftar_materi');
    }
}
