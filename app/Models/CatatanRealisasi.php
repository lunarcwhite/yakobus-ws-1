<?php

namespace App\Models;

use App\Enums\StatusCatatan;
use Illuminate\Database\Eloquent\Model;

class CatatanRealisasi extends Model
{
    protected $table = 'catatan_realisasis';

    protected $fillable = [
        'id_realisasi_anggaran',
        'catatan',
        'created_by',
        'status'
    ];

    protected $casts = [
        'status' => StatusCatatan::class,
    ];

    public function realisasiAnggaran()
    {
        return $this->belongsTo(RealisasiAnggaran::class, 'id_realisasi_anggaran', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function balasanCatatanRealisasi()
    {
        return $this->hasMany(BalasanCatatanRealisasi::class, 'id_catatan_realisasi', 'id');
    }
}
