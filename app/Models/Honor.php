<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Honor extends Model
{
    protected $table = 'honor';

    protected $fillable = [
        'bulan',
        'id_program_kerja',
        'id_employee',
        'ekstrakurikuler',
        'fee',
        'transport',
        'catatan',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function pertemuanHonor()
    {
        return $this->hasMany(PertemuanHonor::class, 'id_honor');
    }
}
