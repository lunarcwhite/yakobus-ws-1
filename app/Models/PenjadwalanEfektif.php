<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanEfektif extends Model
{
    protected $table = 'penjadwalan_efektif';

    protected $fillable = [
        'id_unit',
        'nama',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'created_by',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_unit', 'id');
    }

    public function kategoriPenjadwalan()
    {
        return $this->belongsTo(PenjadwalanKategori::class, 'kategori', 'id');
    }
}
