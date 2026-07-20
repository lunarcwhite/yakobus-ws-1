<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kelas extends Model
{
    protected $fillable = [
        'nama_kelas',
        'id_organization',
        'jumlah_jp_per_minggu',
        'durasi_per_jp',
        'id_jenjang',
        'jumlah_peserta_didik'
    ];

    protected static function booted()
    {
        static::saved(fn() => \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion());
        static::deleted(fn() => \App\Utils\Cache\CacheStd::incrementPenjadwalanGlobalCacheVersion());
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization', 'id');
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class, 'id_jenjang', 'id');
    }

    public function penjadwalanKelas()
    {
        return $this->hasMany(PenjadwalanKelas::class, 'id_kelas', 'id');
    }

    public function penjadwalanEfektif()
    {
        return $this->hasMany(PenjadwalanEfektif::class, 'id_kelas', 'id');
    }

    public function siswa()
    {
        return $this->hasMany(Siswa::class, 'id_kelas');
    }

    public function branchKelas(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BranchKelas::class, 'id_kelas');
    }
}
