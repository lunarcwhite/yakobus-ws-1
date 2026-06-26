<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalasanCatatanRealisasi extends Model
{
    protected $table = 'balasan_catatan_realisasis';

    protected $fillable = [
        'id_catatan_realisasi',
        'catatan',
        'created_by',
        'status'
    ];

    public function catatanRealisasi()
    {
        return $this->belongsTo(CatatanRealisasi::class, 'id_catatan_realisasi', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
