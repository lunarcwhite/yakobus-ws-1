<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownTanggalFrekuensi extends Model
{
    protected $table = 'rundown_tanggal_frekuensis';

    protected $fillable = [
        'tanggal',
        'keterangan',
        'id_tgl_frekuensi'
    ];

    public function rundownEvent()
    {
        return $this->hasMany(RundownEventFrekuensi::class, 'id_tanggal_rundown', 'id');
    }

    public function tanggalPelaksanaanKegiatanFrekuensi()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }
}
