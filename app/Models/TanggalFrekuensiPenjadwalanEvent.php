<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TanggalFrekuensiPenjadwalanEvent extends Model
{
    protected $fillable = [
        'id_penjadwalan_aktivitas',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
    ];

    public function penjadwalanAktivitas()
    {
        return $this->belongsTo(PenjadwalanAktivitas::class, 'id_penjadwalan_aktivitas');
    }
}
