<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        return $this->hasMany(PengajuanHonor::class, 'id_employee', 'id');
    }

    /**
     * Get the panitiaProgramKerja that owns the Employee
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function aktorPanitiaProgramKerja(): HasMany
    {
        return $this->hasMany(AktorPanitiaProgramKerja::class, 'id_employee', 'id');
    }

    /**
     * Get all of the daftarSDMBukanPanitia for the Employee
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function daftarSDMBukanPanitia(): HasMany
    {
        return $this->hasMany(DaftarSDMBukanPanitia::class, 'id_employee', 'id');
    }

    /**
     * Get all of the linimasaProgramKerja for the Employee
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function linimasaProgramKerja(): HasMany
    {
        return $this->hasMany(LinimasaProgramKerja::class, 'id_employee', 'id');
    }
}
