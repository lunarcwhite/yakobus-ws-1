<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeTransport extends Model
{
    protected $table = 'fee_transports';

    protected $fillable = [
        'nama',
        'jumlah',
        'keterangan',
    ];

    protected $casts = [
        'jumlah' => 'float',
    ];

    protected static function booted()
    {
        static::saved(function ($model) {
            \App\Utils\Cache\CacheStd::incrementTransportFeeCacheVersion();
        });

        static::deleted(function ($model) {
            \App\Utils\Cache\CacheStd::incrementTransportFeeCacheVersion();
        });
    }
}
