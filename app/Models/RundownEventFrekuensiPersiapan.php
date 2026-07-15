<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownEventFrekuensiPersiapan extends Model
{
    protected $table = 'rundown_event_frekuensi_persiapans';

    protected $fillable = [
        'id_tanggal_rundown_persiapan',
        'jam_mulai',
        'jam_selesai',
        'id_daftar_materi_persiapan',
        'aktivitas',
        'PIC',
        'lokasi',
        'aktual_mulai',
        'aktual_selesai',
        'aktual_tanggal',
        'materi_tersampaikan',
    ];

    protected $casts = [
        'materi_tersampaikan' => 'boolean',
    ];

    public function rundownTanggalPersiapan()
    {
        return $this->belongsTo(RundownTanggalFrekuensiPersiapan::class, 'id_tanggal_rundown_persiapan', 'id');
    }

    public function daftarMateriPersiapan()
    {
        return $this->belongsTo(DaftarMateriEventFrekuensiPersiapan::class, 'id_daftar_materi_persiapan', 'id');
    }
}
