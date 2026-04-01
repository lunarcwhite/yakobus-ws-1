<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TujuanMateri extends Model
{
    protected $fillable = [
        'id_daftar_materi',
        'tujuan',
        'karakter',
        'indikator'
    ];

    public function daftarMateri()
    {
        return $this->belongsTo(DaftarMateri::class, 'id_daftar_materi', 'id');
    }
}
