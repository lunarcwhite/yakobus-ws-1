<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JamIstirahatEfektifKelas extends Model
{
    protected $fillable = [
        'jam_mulai',
        'jam_selesai',
        'id_penjadwalan_efektif_kelas',
    ];

    public function penjadwalanEfektifKelas()
    {
        return $this->belongsTo(PenjadwalanEfektifKelas::class, 'id_penjadwalan_efektif_kelas');
    }
}
