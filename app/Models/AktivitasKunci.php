<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AktivitasKunci extends Model
{
    protected $table = 'aktivitas_kunci';

    protected $fillable = [

        'id_fase_program_kerja',
        'aktivitas_kunci',
        'output_kunci',
        'keterangan',
        'kode_aktivitas_kunci',
        'target',
    ];

    public function faseProgramKerja()
    {
        return $this->belongsTo(FaseProgramKerja::class, 'id_fase_program_kerja');
    }

    public function linimasaProgramKerja()
    {
        return $this->hasMany(LinimasaProgramKerja::class, 'id_aktivitas_kunci', 'id');
    }
}
