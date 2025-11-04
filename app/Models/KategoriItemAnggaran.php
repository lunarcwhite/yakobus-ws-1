<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriItemAnggaran extends Model
{
    protected $table = 'kategori_item_anggaran';

    public function kategori()
    {
        return $this->belongsTo(KategoriItemAnggaran::class, 'kode_kategori_item_anggaran', 'kode_kategori_item_anggaran');
    }
}
