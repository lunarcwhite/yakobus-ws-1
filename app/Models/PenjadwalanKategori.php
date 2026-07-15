<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenjadwalanKategori extends Model
{
    protected $primaryKey = "id";

    protected static function booted()
    {
        static::saved(fn() => \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion());
        static::deleted(fn() => \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion());
    }

    public $incrementing = false;

    protected $keyType = "string";

    protected $table = "pj_categories";

    protected $fillable = [
        "id",
        "name",
        "color",
        "priority",
        "contoh_kegiatan",
        "sifat_waktu",
    ];

    public function penjadwalanKategori(): HasMany
    {
        return $this->hasMany(KategoriOutcome::class, "id_pj_categories", "id");
    }
}
