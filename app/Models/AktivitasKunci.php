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
        //new created
        'rencana_mulai',
        'rencana_selesai',
        'aktual_selesai',
        'status',
    ];

    public function faseProgramKerja()
    {
        return $this->belongsTo(FaseProgramKerja::class, 'id_fase_program_kerja');
    }

    // public function programKerja()
    // {
    //     return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    // }

    // public function faseAktifitas()
    // {
    //     return $this->belongsTo(FaseAktifitas::class, 'id_fase_aktifitas');
    // }
}
