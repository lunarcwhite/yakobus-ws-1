<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealisasiAnggaran extends Model
{
    protected $fillable = [
        'id_item_anggaran',
        'id_tgl_frekuensi',
        'id_pencairan_anggaran',
        'id_anggaran_program_kerja',
        'id_nota_realisasi_anggaran',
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

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja'));

        static::saving(function ($model) {
            $q1 = $model->q1_kuantitas ?? 1;
            $q2 = $model->q2_frekuensi ?? 1;
            $q3 = $model->q3_volume ?? 1;
            $harga = $model->harga_satuan ?? 0;

            $model->jumlah_q1_q2_q3 = $q1 * $q2 * $q3;
            $model->total = $model->jumlah_q1_q2_q3 * $harga;
        });
    }

    /**
     * Get the programKerja that owns the RealisasiAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */

    public function itemAnggaran()
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran', 'id');
    }

    public function tanggalFrekuensi()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    public function anggaranProgramKerja()
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran_program_kerja', 'id');
    }

    public function notaRealisasiAnggaran()
    {
        return $this->belongsTo(NotaRealisasiAnggaran::class, 'id_nota_realisasi_anggaran');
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

    public function catatanRealisasi()
    {
        return $this->hasMany(CatatanRealisasi::class, 'id_realisasi_anggaran', 'id');
    }
}
