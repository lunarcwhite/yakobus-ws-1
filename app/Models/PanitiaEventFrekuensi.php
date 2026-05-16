<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanitiaEventFrekuensi extends Model
{
    protected $fillable = [
        'id_peran_panitia',
        'id_tgl_frekuensi',
        'tugas'
    ];
    public function peranPanitia()
    {
        return $this->belongsTo(PeranPanitia::class, 'id_peran_panitia', 'id');
    }

    public function aktorPanitiaProgramKerja()
    {
        return $this->hasMany(AktorPanitiaFrekuensi::class, 'id_panitia_frekuensi_event', 'id');
    }

    public function tanggalPelaksanaanKegiatanFrekuensi()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }
}
