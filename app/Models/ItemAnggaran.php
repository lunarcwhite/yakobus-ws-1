<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemAnggaran extends Model
{
    protected $table = 'item_anggaran';

    public function kategoriItemAnggaran()
    {
        return $this->belongsTo(KategoriItemAnggaran::class, 'kode_kategori_item_anggaran', 'kode_kategori_item_anggaran');
    }
}
