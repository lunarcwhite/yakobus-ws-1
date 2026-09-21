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
        'tanggal_dibayarkan' => 'date:Y-m-d',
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
     * IN: Internal Yayasan
     * OUT: External
     * If mixed across pengajuan honor: "IN, OUT"
     */
    public function getInOutAttribute(): string
    {
        $rekapEmp = $this->employee;
        $rekapEmpId = $this->id_employee;

        $types = $this->pengajuanHonor->map(function ($ph) use ($rekapEmp, $rekapEmpId) {
            if (filled($ph->jenis_pelatih)) {
                return strcasecmp(trim($ph->jenis_pelatih), 'Eksternal') === 0 ? 'OUT' : 'IN';
            }

            $emp = $ph->employee ?? $rekapEmp;
            $empId = $ph->id_employee ?? $rekapEmpId;

            if (empty($empId)) {
                return 'OUT';
            }

            return ($emp && $emp->isEksternal()) ? 'OUT' : 'IN';
        })->unique()->values();

        if ($types->isNotEmpty()) {
            return $types->implode(', ');
        }

        if ($this->employee && $this->employee->isEksternal()) {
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
     * Get the payment status for this rekap.
     */
    public function getStatusPembayaranAttribute(): string
    {
        $dibayarkan = (float) $this->dibayarkan;
        $total = (float) $this->total_honor;

        if ($dibayarkan <= 0) {
            return 'Belum Dibayar';
        }
        if ($dibayarkan < $total) {
            return 'Dibayar Sebagian';
        }
        if ($dibayarkan > $total) {
            return 'Kelebihan Bayar';
        }

        return 'Lunas';
    }

    /**
     * Get the badge color for the payment status.
     */
    public function getStatusPembayaranColorAttribute(): string
    {
        return match ($this->status_pembayaran) {
            'Belum Dibayar', 'Kelebihan Bayar' => 'danger',
            'Dibayar Sebagian' => 'warning',
            'Lunas' => 'success',
            default => 'secondary',
        };
    }

    /**
     * Mutator to ensure nama is stored in uppercase
     */
    public function setNamaAttribute($value): void
    {
        $this->attributes['nama'] = $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null;
    }

    /**
     * Mutator to handle blank/empty values and format tanggal_dibayarkan to Y-m-d
     */
    public function setTanggalDibayarkanAttribute($value): void
    {
        if (blank($value)) {
            $this->attributes['tanggal_dibayarkan'] = null;
            return;
        }

        if ($value instanceof \DateTimeInterface) {
            $this->attributes['tanggal_dibayarkan'] = $value->format('Y-m-d');
            return;
        }

        try {
            $this->attributes['tanggal_dibayarkan'] = \Carbon\Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            $this->attributes['tanggal_dibayarkan'] = $value;
        }
    }

    /**
     * Hitung ulang total honor berdasarkan pengajuan yang terhubung.
     */
    public function recalculateTotal(): void
    {
        $remainingCount = $this->pengajuanHonor()->count();
        if ($remainingCount === 0 && (float) $this->dibayarkan == 0) {
            $this->delete();
        } else {
            $this->update([
                'total_honor' => (float) $this->pengajuanHonor()->sum('total_amount'),
            ]);
        }
    }

    protected static function booted()
    {
        static::saving(function ($model) {
            if ($model->exists && $model->total_honor === null) {
                $model->total_honor = (float) $model->pengajuanHonor()->sum('total_amount');
            }
        });

        static::saved(function ($model) {
            if ($model->wasChanged(['total_honor', 'dibayarkan', 'bulan', 'id_organization'])) {
                \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
                \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
            }
        });

        static::deleted(function ($model) {
            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
            \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
        });
    }
}
