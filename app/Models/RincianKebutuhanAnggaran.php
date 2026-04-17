<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianKebutuhanAnggaran extends Model
{
    protected $fillable = [
        'item_kebutuhan',
        'tanggal_mulai_dibutuhkan',
        'tanggal_selesai_dibutuhkan',
        'jumlah',
        'id_kebutuhan_anggaran',
        'id_satuan_kuantitas',
        'id_klasifikasi_kebutuhan',
    ];

    public function kebutuhanAnggaran()
    {
        return $this->belongsTo(KebutuhanAnggaran::class, 'id_kebutuhan_anggaran');
    }

    public function satuanKuantitas()
    {
        return $this->belongsTo(SatuanKuantitas::class, 'id_satuan_kuantitas');
    }

    public function klasifikasiKebutuhan()
    {
        return $this->belongsTo(klasifikasiKebutuhan::class, 'id_klasifikasi_kebutuhan');
    }
}
