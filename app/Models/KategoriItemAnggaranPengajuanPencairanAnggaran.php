<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriItemAnggaranPengajuanPencairanAnggaran extends Model
{
    protected $table = 'list_kategori_item_pencairan';

    protected $fillable = [
        'id_pencairan_anggaran',
        'id_kategori_item_anggaran',
    ];

    /**
     * Get the user that owns the KategoriItemAnggaranPengajuanPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    /**
     * Get the user that owns the KategoriItemAnggaranPengajuanPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function kategoriItemAnggaran()
    {
        return $this->belongsTo(KategoriItemAnggaran::class, 'id_kategori_item_anggaran', 'id');
    }
}
