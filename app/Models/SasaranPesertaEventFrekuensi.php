<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SasaranPesertaEventFrekuensi extends Model
{
    protected $fillable = [
        'id_tgl_event_frekuensi',
        'jumlah_peserta',
        'realisasi_peserta',
        'id_jenjang',
        'id_satuan_peserta'
    ];

    protected $casts = [
        'jumlah_peserta' => 'integer',
        'realisasi_peserta' => 'integer',
    ];

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_event_frekuensi');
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
