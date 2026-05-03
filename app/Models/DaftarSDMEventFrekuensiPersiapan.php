<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarSDMEventFrekuensiPersiapan extends Model
{
    protected $table = 'daftar_sdm_event_frekuensi_persiapans';

    protected $fillable = [
        'id_tgl_frekuensi',
        'id_original',
        'peran',
        'tugas',
    ];

    public function parent()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    public function original()
    {
        return $this->belongsTo(DaftarSDMEventFrekuensi::class, 'id_original', 'id');
    }

    public function aktorSdmPersiapan()
    {
        return $this->hasMany(AktorSdmEventFrekuensiPersiapan::class, 'id_daftar_sdm_frekuensi_persiapan', 'id');
    }
}
