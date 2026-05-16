<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianKebutuhanEventFrekuensi extends Model
{
    protected $table = 'rincian_kebutuhan_event';
    protected $fillable = [
        'item_kebutuhan',
        'tanggal_mulai_dibutuhkan',
        'tanggal_selesai_dibutuhkan',
        'jumlah',
        'id_kebutuhan_event',
        'id_satuan_kuantitas',
        'id_klasifikasi_kebutuhan',
    ];

    public function kebutuhanEvent()
    {
        return $this->belongsTo(KebutuhanEventFrekuensi::class, 'id_kebutuhan_event');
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
