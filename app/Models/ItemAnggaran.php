<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemAnggaran extends Model
{
    protected $table = 'item_anggaran';

    protected $primaryKey = 'kode_item_anggaran';

    public $incrementing = false;

    protected $keyType = 'string';

    public function kategoriItemAnggaran()
    {
        return $this->belongsTo(KategoriItemAnggaran::class, 'kategori_item_anggaran_id', 'id');
    }
}
