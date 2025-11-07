<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AktivitasKunci extends Model
{
    protected $table = 'aktivitas_kunci';

    protected $fillable = [
        'id_program_kerja',
        'id_fase_aktifitas',
        'aktivitas_kunci',
        'output_kunci',
        'keterangan',
        'kode_aktivitas_kunci',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function faseAktifitas()
    {
        return $this->belongsTo(FaseAktifitas::class, 'id_fase_aktifitas');
    }
}
