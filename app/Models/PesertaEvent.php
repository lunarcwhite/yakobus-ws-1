<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesertaEvent extends Model
{
    protected $fillable = [
        'nama',
        'kelompok',
        'keterangan',
        'status_kehadiran',
        'id_tanggal_pelaksanaan_kegiatan',
        'id_internal_eksternal',
        'id_kategori_aktor',
    ];

    public function internalEksternal()
    {
        return $this->belongsTo(InternalEksternal::class, 'id_internal_eksternal');
    }

    public function kategoriAktor()
    {
        return $this->belongsTo(KategoriAktor::class, 'id_kategori_aktor');
    }
}
