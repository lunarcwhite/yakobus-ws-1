<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiWeeklyDatesEvent extends Model
{
    protected $fillable = [
        'id_tgl_penjadwalan',
        'hari1',
        'hari2'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(PenjadwalanAktivitas::class, 'id_tgl_penjadwalan', 'id');
    }
}
