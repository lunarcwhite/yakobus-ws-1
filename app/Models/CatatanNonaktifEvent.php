<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanNonaktifEvent extends Model
{
    protected $table = 'catatan_nonaktif_events';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));
    }

    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'catatan',
        'created_by'
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function balasanCatatanNonaktifEvent()
    {
        return $this->hasMany(BalasanCatatanNonaktifEvent::class, 'id_catatan_nonaktif_event');
    }
}
