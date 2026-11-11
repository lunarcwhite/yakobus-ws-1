<?php

namespace App\Models;

use App\Utils\Cache\CacheStd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterFeeBinaPrestasiAkademik extends Model
{
    protected $table = 'master_fee_bina_prestasi_akademik';

    protected $fillable = [
        'id_organization',
        'bp_id',
        'unit_id',
        'nama_kegiatan',
        'fee_pertemuan',
        'fee_alternate',
        'is_active',
    ];

    protected $casts = [
        'fee_pertemuan' => 'float',
        'fee_alternate' => 'float',
        'is_active' => 'boolean',
    ];

    /**
     * Get the organization that owns the MasterFeeBinaPrestasiAkademik
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization', 'id');
    }

    protected static function booted(): void
    {
        static::saved(fn() => CacheStd::incrementBinaPrestasiAkademikRatesCacheVersion());
        static::deleted(fn() => CacheStd::incrementBinaPrestasiAkademikRatesCacheVersion());
    }
}
