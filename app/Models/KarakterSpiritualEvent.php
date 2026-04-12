<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KarakterSpiritualEvent extends Model
{
    protected $fillable = [
        'id_tgl_event',
        'id_tujuan_karakter_spiritual'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event', 'id');
    }

    public function tujuanKarakterSpiritual()
    {
        return $this->belongsTo(TujuanKarakterSpiritual::class, 'id_tujuan_karakter_spiritual', 'id');
    }
}
