<?php

namespace App\Models;

use App\Enums\Bulan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekapHonorPerOrang extends Model
{
    protected $table = 'rekap_honor_per_orangs';

    protected $fillable = [
        'bulan',
        'id_employee',
        'pelatih_id',
        'nama',
        'id_organization',
        'total_honor',
        'dibayarkan',
        'tanggal_dibayarkan',
        'catatan',
    ];

    protected $casts = [
        'bulan' => Bulan::class,
        'id_employee' => 'integer',
        'id_organization' => 'integer',
        'total_honor' => 'float',
        'dibayarkan' => 'float',
        // 'tanggal_dibayarkan' => 'date',
    ];

    /**
     * Get the employee associated with the rekap.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    /**
     * Get the organization/unit associated with the rekap.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    /**
     * Get the pengajuan honor items linked to this rekap.
     */
    public function pengajuanHonor(): HasMany
    {
        return $this->hasMany(PengajuanHonor::class, 'rekap_honor_per_orang_id');
    }

    /**
     * Get the comma-separated unit names linked to this rekap across all pengajuan honor.
     */
    public function getUnitListAttribute(): string
    {
        $units = $this->pengajuanHonor->pluck('unit')->unique()->filter()->values();

        if ($units->isNotEmpty()) {
            return $units->implode(', ');
        }

        return $this->organization?->nama_organization ?? '-';
    }

    /**
     * Get the IN/OUT category for this rekap.
     * IN: Internal Yayasan (id_employee exists and employee.unit != 'EKSTERNAL')
     * OUT: External (id_employee is null, or employee.unit == 'EKSTERNAL', or pelatih_id)
     * If mixed across pengajuan honor: "IN, OUT"
     */
    public function getInOutAttribute(): string
    {
        $rekapEmp = $this->employee;
        $rekapEmpId = $this->id_employee;

        $types = $this->pengajuanHonor->map(function ($ph) use ($rekapEmp, $rekapEmpId) {
            $emp = $ph->employee ?? $rekapEmp;
            $empId = $ph->id_employee ?? $rekapEmpId;

            if (empty($empId)) {
                return 'OUT';
            }

            $empUnit = strtoupper(trim((string)($emp?->unit ?? '')));
            return ($empUnit === 'EKSTERNAL') ? 'OUT' : 'IN';
        })->unique()->values();

        if ($types->isNotEmpty()) {
            return $types->implode(', ');
        }

        if ($this->employee && strtoupper(trim((string)$this->employee->unit)) === 'EKSTERNAL') {
            return 'OUT';
        }

        if ($this->id_employee) {
            return 'IN';
        }

        if ($this->pelatih_id) {
            return 'OUT';
        }

        return '-';
    }

    /**
     * Mutator to ensure nama is stored in uppercase
     */
    public function setNamaAttribute($value): void
    {
        $this->attributes['nama'] = $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null;
    }

    /**
     * Mutator to handle blank/empty values for tanggal_dibayarkan
     */
    public function setTanggalDibayarkanAttribute($value)
    {
        $this->attributes['tanggal_dibayarkan'] = blank($value) ? null : $value;
    }

    protected static function booted()
    {
        static::saving(function ($model) {
            if ($model->exists) {
                $model->total_honor = (float) $model->pengajuanHonor()->sum('total_amount');
            }
        });

    static::saved(function ($model) {
            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
            \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
        });

        static::deleted(function ($model) {
        \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
        \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
        });
    }
}
