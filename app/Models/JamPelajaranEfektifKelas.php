<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JamPelajaranEfektifKelas extends Model
{
    protected $table = 'penjadwalan_efektif_kelas';

    protected $fillable = [
        'id_penjadwalan_efektif_kelas',
        'jam_mulai',
        'jam_selesai',
    ];

    public function penjadwalanEfektifKelas()
    {
        return $this->belongsTo(PenjadwalanEfektifKelas::class, 'id_penjadwalan_efektif_kelas');
    }
}
