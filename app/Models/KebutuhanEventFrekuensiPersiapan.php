<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KebutuhanEventFrekuensiPersiapan extends Model
{
    protected $table = 'kebutuhan_event_frekuensi_persiapans';

    protected $fillable = [
        'id_tgl_frekuensi',
        'id_original',
        'penyedia_kebutuhan',
        'tanggal_mulai_dibutuhkan',
    ];

    public function parent()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    public function original()
    {
        return $this->belongsTo(KebutuhanEventFrekuensi::class, 'id_original', 'id');
    }

    public function rincianKebutuhanEventPersiapan()
    {
        return $this->hasMany(RincianKebutuhanEventFrekuensiPersiapan::class, 'id_kebutuhan_event_persiapan', 'id');
    }
}
