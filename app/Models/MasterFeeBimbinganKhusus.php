<?php

namespace App\Models;

use App\Utils\Cache\CacheStd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterFeeBimbinganKhusus extends Model
{
    protected $table = 'master_fee_bimbingan_khusus';

    protected $fillable = ['id_organization', 'binsus_id', 'unit_id', 'nama_kegiatan', 'fee_pertemuan', 'fee_alternate', 'is_active'];

    protected $casts = ['fee_pertemuan' => 'float', 'fee_alternate' => 'float', 'is_active' => 'boolean'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    protected static function booted(): void
    {
        static::saved(fn () => CacheStd::incrementBimbinganKhususRatesCacheVersion());
        static::deleted(fn () => CacheStd::incrementBimbinganKhususRatesCacheVersion());
    }
}
