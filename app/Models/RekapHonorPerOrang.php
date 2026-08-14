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
