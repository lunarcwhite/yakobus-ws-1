<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RundownTanggal extends Model
{
    protected $fillable = [
        'tanggal',
        'keterangan',
        'id_tanggal_pelaksanaan_kegiatan'
    ];

    public function rundownEvent()
    {
        return $this->hasMany(RundownEvent::class, 'id_tanggal_rundown', 'id');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->hasMany(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }
}
