<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiWeeklyDatesDesain extends Model
{
    protected $fillable = [
        'id_tgl_event',
        'hari1',
        'hari2'
    ];

    public function tanggalPelaksanaanKegiatanDesain()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatanDesain::class, 'id_tgl_event', 'id');
    }
}
