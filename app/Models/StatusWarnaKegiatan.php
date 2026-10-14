<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusWarnaKegiatan extends Model
{
    protected $table = 'status_warna_kegiatans';

    protected $fillable = [
        'status',
        'kode_hex',
        'makna',
        'masuk_grid',
        'dihitung_sebagai_hari_terdampak',
        'contoh',
        'cara_baca',
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->hasMany(TanggalPelaksanaanKegiatan::class, 'id_status_warna_kegiatan', 'id');
    }
}
