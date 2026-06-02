<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExcludeProjectFromCalculateJp extends Model
{
    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'custom_jp'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }
}
