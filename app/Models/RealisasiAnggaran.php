<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealisasiAnggaran extends Model
{
    protected $fillable = [
        'id_item_anggaran',
        'id_bulan_pelaporan_lpj',
        'keterangan',
        'q1_kuantitas',
        'id_satuan_kuantitas',
        'q2_frekuensi',
        'id_satuan_frekuensi',
        'q3_volume',
        'id_satuan_volume',
        'jumlah_q1_q2_q3',
        'harga_satuan',
        'total',
    ];

    /**
     * Get the programKerja that owns the RealisasiAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */

    public function itemAnggaran()
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran', 'id');
    }

    public function bulanPelaporanLPJ()
    {
        return $this->belongsTo(BulanPelaporanLPJ::class, 'id_bulan_pelaporan_lpj', 'id');
    }

    public function satuanKuantitas()
    {
        return $this->belongsTo(SatuanKuantitas::class, 'id_satuan_kuantitas');
    }

    public function satuanFrekuensi()
    {
        return $this->belongsTo(SatuanFrekuensi::class, 'id_satuan_frekuensi');
    }   

    public function satuanVolume()
    {
        return $this->belongsTo(SatuanVolume::class, 'id_satuan_volume');
    }

}
