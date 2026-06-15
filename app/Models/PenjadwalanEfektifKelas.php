<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanEfektifKelas extends Model
{
    protected static function booted()
    {
        static::saved(fn () => \App\Utils\Cache\CacheStd::incrementKelasSchedulesCacheVersion());
        static::deleted(fn () => \App\Utils\Cache\CacheStd::incrementKelasSchedulesCacheVersion());
    }

    protected $table = 'penjadwalan_efektif_kelas';

    protected $fillable = [
        'id_penjadwalan_efektif',
        'id_penjadwalan_kelas',
        'jam_mulai_sekolah',
        'jam_selesai_sekolah',
        'jam_efektif_mulai_pembelajaran',
        'jam_efektif_selesai_pembelajaran',
        'durasi_jp',
        'status',
    ];

    public function penjadwalanEfektif()
    {
        return $this->belongsTo(PenjadwalanEfektif::class, 'id_penjadwalan_efektif', 'id');
    }

    public function penjadwalanKelas()
    {
        return $this->belongsTo(PenjadwalanKelas::class, 'id_penjadwalan_kelas', 'id');
    }

    public function jamPelajaranEfektifKelas()
    {

        return $this->hasMany(JamPelajaranEfektifKelas::class, 'id_penjadwalan_efektif_kelas', 'id');
    }

    public function jamIstirahatEfektifKelas()
    {
        return $this->hasMany(JamIstirahatEfektifKelas::class, 'id_penjadwalan_efektif_kelas', 'id');
    }
}
