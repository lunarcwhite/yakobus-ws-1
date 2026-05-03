<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownTanggalFrekuensiPersiapan extends Model
{
    protected $table = 'rundown_tanggal_frekuensi_persiapans';

    protected $fillable = [
        'id_tgl_frekuensi',
        'id_original',
        'tanggal',
        'keterangan',
    ];

    public function parent()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    public function original()
    {
        return $this->belongsTo(RundownTanggalFrekuensi::class, 'id_original', 'id');
    }

    public function rundownEventPersiapan()
    {
        return $this->hasMany(RundownEventFrekuensiPersiapan::class, 'id_tanggal_rundown_persiapan', 'id');
    }
}
