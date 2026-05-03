<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanitiaEventFrekuensiPersiapan extends Model
{
    protected $table = 'panitia_event_frekuensi_persiapans';

    protected $fillable = [
        'id_tgl_frekuensi',
        'id_original',
        'id_peran_panitia',
        'tugas'
    ];

    public function parent()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    public function original()
    {
        return $this->belongsTo(PanitiaEventFrekuensi::class, 'id_original', 'id');
    }

    public function peranPanitia()
    {
        return $this->belongsTo(PeranPanitia::class, 'id_peran_panitia', 'id');
    }

    public function aktorPanitiaPersiapan()
    {
        return $this->hasMany(AktorPanitiaFrekuensiPersiapan::class, 'id_panitia_frekuensi_persiapan', 'id');
    }
}
