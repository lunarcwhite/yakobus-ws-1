<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianPesertaEventFrekuensi extends Model
{
    protected $fillable = [
        'id_kategori_aktor',
        'id_tgl_frekuensi',
        'jenjang',
        'nama_peserta',
        'unit',
        'kehadiran',
    ];

    protected $casts = [
        'kehadiran' => 'boolean',
    ];

    public function kategoriAktor()
    {
        return $this->belongsTo(KategoriAktor::class, 'id_kategori_aktor');
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }
}
