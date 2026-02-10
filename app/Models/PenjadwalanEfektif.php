<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanEfektif extends Model
{
    protected $table = 'penjadwalan_efektif';

    protected $fillable = [
        'id_kelas',
        'nama',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'created_by',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id');
    }
}
