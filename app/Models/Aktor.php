<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aktor extends Model
{
    protected $table = 'aktor';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'id_employee',
        'id_darci',
        'id_peran',
        'unit_bagian_terkait',
        'keterangan',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function darci()
    {
        return $this->belongsTo(Darci::class, 'id_darci');
    }

    public function peran()
    {
        return $this->belongsTo(Peran::class, 'id_peran');
    }
}
