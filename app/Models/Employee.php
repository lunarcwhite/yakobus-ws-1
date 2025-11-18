<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $table = 'employee';

    protected $fillable = [
        'employee_id',
        'nama',
        'job_position',
        'job_level',
    ];

    public function pengajuanHonor()
    {
        return $this->hasMany(PengajuanHonor::class, 'id_program_kerja', 'id');
    }
}
