<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterFeeBinaPrestasiAkademik extends Model
{
    protected $table = 'master_fee_bina_prestasi_akademik';

    protected $fillable = [
        'bp_id',
        'unit_id',
        'nama_kegiatan',
        'fee_pertemuan',
        'is_active'
    ];

    protected $casts = [
        'fee_pertemuan' => 'float',
        'is_active' => 'boolean'
    ];

    protected static function booted(): void
    {
        static::saved(fn() => \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikRatesCacheVersion());
        static::deleted(fn() => \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikRatesCacheVersion());
    }
}
