<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $table = 'employee';

    protected $fillable = [
        'id_employee_ws4',
        'employee_id',
        'user_id',
        'nama',
        'mobile_phone',
        'job_position',
        'job_level',
        'email',
        'unit',
        'is_active',
        'employment_status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function aktor(): HasMany
    {
        return $this->hasMany(Aktor::class, 'id_employee', 'id');
    }

    /**
     * Get the panitiaProgramKerja that owns the Employee
     */
    public function aktorPanitiaProgramKerja(): HasMany
    {
        return $this->hasMany(AktorPanitiaProgramKerja::class, 'id_employee', 'id');
    }

    /**
     * Get all of the daftarSDMBukanPanitia for the Employee
     */
    public function daftarSDMBukanPanitia(): HasMany
    {
        return $this->hasMany(DaftarSDMBukanPanitia::class, 'id_employee', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Get all of the linimasaProgramKerja for the Employee
     */
    public function linimasaProgramKerja(): HasMany
    {
        return $this->hasMany(LinimasaProgramKerja::class, 'id_employee', 'id');
    }

    public function tanggalPelaksanaanKegiatan(): HasMany
    {
        return $this->hasMany(TanggalPelaksanaanKegiatan::class, 'id_employee', 'id');
    }

    public function branchKelas(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(BranchKelas::class, 'id_employee');
    }

    public function organizations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'employee_organization', 'id_employee', 'id_organization')
            ->withTimestamps();
    }

    /** Alias relationship untuk kompatibilitas eager loading with('organization') / whereHas('organization') */
    public function organization(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->organizations();
    }

    public function positions(): HasMany
    {
        return $this->hasMany(EmployeePosition::class, 'id_employee', 'id');
    }

    public function structuralPositions(): HasMany
    {
        return $this->hasMany(EmployeePosition::class, 'id_employee', 'id')
            ->where('job_type', 'Struktural');
    }

    public function additionalPositions(): HasMany
    {
        return $this->hasMany(EmployeePosition::class, 'id_employee', 'id')
            ->where('is_additional', true);
    }

    /**
     * Menentukan apakah pegawai merupakan tenaga eksternal berdasarkan status ikatan kerja (PKS atau PKH).
     */
    public function isEksternal(): bool
    {
        $status = strtoupper(trim((string) $this->employment_status));
        return in_array($status, ['PKS', 'PKH'], true);
    }

    /**
     * Menentukan apakah pegawai merupakan tenaga internal yayasan.
     */
    public function isInternal(): bool
    {
        return ! $this->isEksternal();
    }
}
