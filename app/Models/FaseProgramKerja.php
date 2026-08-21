<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaseProgramKerja extends Model
{
    protected $table = 'fase_program_kerja';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'id_fase_aktifitas',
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

    public function aktivitasKunci()
    {
        return $this->hasMany(AktivitasKunci::class, 'id_fase_program_kerja');
    }

    public function linimasaProgramKerja()
    {
        return $this->hasManyThrough(
            LinimasaProgramKerja::class,
            AktivitasKunci::class,
            // AktivitasKunci belongsTo FaseProgramKerja
            'id_fase_program_kerja',
            // Linimasa belongsTo AktivitasKunci
            'id_aktivitas_kunci',
            // ProgramKerja -> FaseProgramKerja
            'id',
            'id',
        );
    }
}
