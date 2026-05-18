<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriAktor extends Model
{
    protected $fillable = [
        'kategori'
    ];
    public function rincianPeserta()
    {
        return $this->hasMany(RincianPesertaEventFrekuensi::class, 'id_kategori_aktor');
    }
}
