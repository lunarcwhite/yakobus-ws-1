<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemAnggaran extends Model
{
    protected $table = 'item_anggaran';

    protected $fillable = [
        'kode_kategori_item_anggaran',
        'kode_item_anggaran',
        'nama_item_anggaran',
        'kategori_item_anggaran_id',
        'besaran',
        'satuan',
        'keterangan',
    ];

    public function kategoriItemAnggaran()
    {
        return $this->belongsTo(KategoriItemAnggaran::class, 'kategori_item_anggaran_id', 'id');
    }

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, 'id_item_anggaran', 'id');
    }

    /**
     * Get all of the comments for the ItemAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_item_anggaran', 'id');
    }

    /**
     * Get all of the daftarKebutuhan for the ItemAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function daftarKebutuhan()
    {
        return $this->hasMany(DaftarKebutuhan::class, 'id_item_anggaran', 'id');
    }
}
