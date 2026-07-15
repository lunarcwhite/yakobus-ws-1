<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanHariLibur extends Model
{
    protected $table = 'pj_holidays';

    protected static function booted()
    {
        static::saved(fn() => \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion());
        static::deleted(fn() => \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion());
    }

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'description',
    ];
}
