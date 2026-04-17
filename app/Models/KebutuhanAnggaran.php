<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KebutuhanAnggaran extends Model
{
    protected $fillable = [
        'id_anggaran_program_kerja',
        'penyedia_kebutuhan',
    ];

    public function anggaranProgramKerja()
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran_program_kerja');
    }

    public function rincianKebutuhanAnggaran()
    {
        return $this->hasMany(RincianKebutuhanAnggaran::class, 'id_kebutuhan_anggaran');
    }
}
