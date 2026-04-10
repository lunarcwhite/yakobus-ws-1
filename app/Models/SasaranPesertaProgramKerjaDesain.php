<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SasaranPesertaProgramKerjaDesain extends Model
{
    protected $fillable = [
        'id_tgl_event',
        'jumlah_peserta',
        'id_jenjang',
        'id_satuan_peserta'
    ];

    public function tanggalPelaksanaanKegiatanDesain()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatanDesain::class, 'id_tgl_event');
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class, 'id_jenjang');
    }

    public function satuanPeserta()
    {
        return $this->belongsTo(SatuanPeserta::class, 'id_satuan_peserta');
    }
}
