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

    protected static ?float $defaultAmountMemo = null;

    public static function getDefaultAmount(): float
    {
        if (static::$defaultAmountMemo !== null) {
            return static::$defaultAmountMemo;
        }

        $version = \App\Utils\Cache\CacheStd::getTransportFeeCacheVersion();
        $key = \App\Utils\Cache\CacheStd::key('transport_fee', 'default_amount', $version);

        return static::$defaultAmountMemo = (float) \App\Utils\Cache\CacheStd::remember($key, function () {
            return (float) (static::query()->first()?->jumlah ?? 60000);
        }, \App\Utils\Cache\CacheStd::DEFAULT_TTL_MINUTES);
    }

    public static function resetDefaultAmountMemo(): void
    {
        static::$defaultAmountMemo = null;
    }

    protected static function booted()
    {
        static::saved(function ($model) {
            static::resetDefaultAmountMemo();
            \App\Utils\Cache\CacheStd::incrementTransportFeeCacheVersion();
        });

        static::deleted(function ($model) {
            static::resetDefaultAmountMemo();
            \App\Utils\Cache\CacheStd::incrementTransportFeeCacheVersion();
        });
    }
}
