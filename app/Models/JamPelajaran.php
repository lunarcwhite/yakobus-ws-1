<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JamPelajaran extends Model
{
    protected $table = 'jam_pelajaran';

    protected $fillable = [
        'id_penjadwalan_kelas',
        'jam_mulai',
        'jam_selesai',
    ];

    public function penjadwalanKelas()
    {
        return $this->belongsTo(PenjadwalanKelas::class, 'id_penjadwalan_kelas', 'id');
    }
}
