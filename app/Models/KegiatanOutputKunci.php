<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KegiatanOutputKunci extends Model
{
    protected $fillable = [
        'id_tgl_event',
        'id_output_outcome'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event', 'id');
    }

    public function outputOutcome()
    {
        return $this->belongsTo(OutputOutcome::class, 'id_output_outcome', 'id');
    }
}
