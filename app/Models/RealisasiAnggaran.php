<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealisasiAnggaran extends Model
{
    protected $fillable = [
        'id_program_kerja',
        'id_item_anggaran',
        'id_bulan_pelaporan_lpj',
        'keterangan',
        'q1_kuantitas',
        'satuan_kuantitas',
        'q2_frekuensi',
        'satuan_frekuensi',
        'q3_volume',
        'satuan_volume',
        'jumlah_q1_q2_q3',
        'harga_satuan',
        'total',
    ];

    /**
     * Get the programKerja that owns the RealisasiAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    public function itemAnggaran()
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran', 'id');
    }

    public function bulanPelaporanLPJ()
    {
        return $this->belongsTo(BulanPelaporanLPJ::class, 'id_bulan_pelaporan_lpj', 'id');
    }

}
