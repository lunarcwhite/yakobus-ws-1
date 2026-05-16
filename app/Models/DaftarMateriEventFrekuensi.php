<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarMateriEventFrekuensi extends Model
{
    protected $fillable = [
        'id_output_outcome',
        'keterangan',
        'materi',
        'id_tgl_frekuensi',
        'deskripsi'
    ];


    public function outputOutcome()
    {
        return $this->belongsTo(OutputOutcome::class, 'id_output_outcome', 'id');
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    // public function rundownEvent()
    // {
    //     return $this->hasMany(RundownEvent::class, 'id_daftar_materi');
    // }
}
