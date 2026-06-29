<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriItemAnggaran extends Model
{
    protected $table = 'kategori_item_anggaran';

    protected $fillable = [
        // 'kode_kategori_item_anggaran', deleted
        'nama_kategori_item_anggaran',
        'keterangan',
        'max_perubahan_persen',
        'id_satuan_kuantitas',
        'id_satuan_frekuensi',
        'id_satuan_volume'
    ];

    // protected static function booted()
    // {
    //     static::creating(function ($model) {
    //         if (empty($model->kode_kategori_item_anggaran)) {
    // 
    //             $latest = self::orderByDesc('kode_kategori_item_anggaran')->first();
    //             $next = $latest ? (floatval(explode('-', $latest->kode_kategori_item_anggaran)[1]) + 0.01) : 11001.01;
    //             $model->kode_kategori_item_anggaran = "5-{$next}";
    //         }
    //     });
    // }

    public function itemAnggaran()
    {
        return $this->hasMany(ItemAnggaran::class, 'kategori_item_anggaran_id', 'id');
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

    public function notaPenggunaanAnggaran()
    {
        return $this->belongsToMany(NotaPenggunaanAnggaran::class, 'kategori_item_anggaran_nota', 'id_kategori_item_anggaran', 'id_nota_penggunaan_anggaran');
    }

    public function notaRealisasiAnggaran()
    {
        return $this->belongsToMany(NotaRealisasiAnggaran::class, 'kategori_item_anggaran_nota_realisasi', 'id_kategori_item_anggaran', 'id_nota_realisasi_anggaran');
    }
}
