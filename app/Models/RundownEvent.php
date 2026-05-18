<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownEvent extends Model
{
    protected $fillable = [
        'jam_mulai',
        'jam_selesai',
        'id_daftar_materi',
        'aktivitas',
        'PIC',
        'lokasi',
        'id_tanggal_rundown'
    ];

    public function rundownTanggal()
    {
        return $this->belongsTo(RundownTanggal::class, 'id_tanggal_rundown');
    }

    public function daftarMateri()
    {
        return $this->belongsTo(DaftarMateri::class, 'id_daftar_materi');
    }
}
