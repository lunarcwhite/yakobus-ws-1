<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TanggalFrekuensiPenjadwalanEvent extends Model
{
    protected static function booted()
    {
        static::saved(fn () => \App\Utils\Cache\CacheStd::incrementActivitiesCacheVersion());
        static::deleted(fn () => \App\Utils\Cache\CacheStd::incrementActivitiesCacheVersion());
    }

    protected $fillable = [
        'id_penjadwalan_aktivitas',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
        'is_active',
    ];

    public function penjadwalanAktivitas()
    {
        return $this->belongsTo(PenjadwalanAktivitas::class, 'id_penjadwalan_aktivitas');
    }
}
