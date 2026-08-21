<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiWeeklyDates extends Model
{
    protected $fillable = [
        'id_tgl_event',
        'hari1',
        'hari2'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event', 'id');
    }
}
