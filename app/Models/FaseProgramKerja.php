<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaseProgramKerja extends Model
{
    protected $table = 'fase_program_kerja';

    protected $fillable = [
        'id_program_kerja',
        'id_fase_aktifitas',
        'rencana_mulai',
        'rencana_selesai',
        'aktual_selesai',
        'status',
        'keterangan',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function faseAktifitas()
    {
        return $this->belongsTo(FaseAktifitas::class, 'id_fase_aktifitas');
    }

    public function aktifitasKunci()
    {
        return $this->hasMany(AktivitasKunci::class, 'id_fase_program_kerja');
    }
}
