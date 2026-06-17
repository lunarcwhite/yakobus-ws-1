<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExcludeProjectFromCalculateJp extends Model
{
    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'custom_jp'
    ];

    protected static function booted()
    {
        $clearCache = function ($model) {
            $event = $model->tanggalPelaksanaanKegiatan;
            if ($event && $event->id_program_kerja) {
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $event->id_program_kerja, 'schedule_conflicts');
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $event->id_program_kerja, 'overlap_date');
                $pk = $event->programKerja;
                if ($pk && $pk->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $pk->id_organization);
                }
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }
}
