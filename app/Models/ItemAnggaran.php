<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

enum isEditable: int
{
    case No = 0;
    case Yes = 1;
}
class ItemAnggaran extends Model
{
    protected $table = 'item_anggaran';

    protected $fillable = [
        // 'kode_kategori_item_anggaran', deleted
        // 'kode_item_anggaran', deleted
        'nama_item_anggaran',
        'kategori_item_anggaran_id',
        // 'besaran', deleted
        // 'satuan',deleted
        'satuan_item_anggaran',
        'volume_durasi',
        'satuan_durasi',
        'budget_item_anggaran',
        'isEditable',
        'keterangan',
    ];

    protected $casts = [
        'isEditable' => isEditable::class,
    ];

    protected function durasi(): Attribute
    {
        return Attribute::get(fn() => "{$this->volume_durasi} {$this->satuan_durasi}");
    }

    protected function budget(): Attribute
    {
        return Attribute::get(fn() => "Rp. {$this->budget_item_anggaran} / {$this->satuan_item_anggaran}");
    }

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
