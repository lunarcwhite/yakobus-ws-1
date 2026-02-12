<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JamIstirahat extends Model
{
    protected $fillable = [
        'jam_mulai',
        'jam_selesai',
        'id_penjadwalan_kelas',
    ];

    public function penjadwalanKelas(): BelongsTo
    {
        return $this->belongsTo(PenjadwalanKelas::class, 'id_penjadwalan_kelas', 'id');
    }
}
