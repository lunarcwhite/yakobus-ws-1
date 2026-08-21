<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenggunaanAnggaran extends Model
{
    protected $table = 'penggunaan_anggarans';

    protected $fillable = [
        'id_tanggal_frekuensi_pelaksanaan_project',
        'id_nota_penggunaan_anggaran',
        'jenis_pembayaran',
        'id_item_anggaran',
        'kuantitas',
        'id_satuan_kuantitas',
        'frekuensi',
        'id_satuan_frekuensi',
        'volume',
        'id_satuan_volume',
        'harga_satuan',
        'jumlah',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'));

        static::saving(function ($model) {
            $model->jumlah = ($model->kuantitas ?? 0) * ($model->frekuensi ?? 1) * ($model->volume ?? 0) * ($model->harga_satuan ?? 0);
        });
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tanggal_frekuensi_pelaksanaan_project');
    }

    public function notaPenggunaanAnggaran()
    {
        return $this->belongsTo(NotaPenggunaanAnggaran::class, 'id_nota_penggunaan_anggaran');
    }

    public function itemAnggaran()
    {
        return $this->belongsTo(ItemAnggaran::class, 'id_item_anggaran');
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
