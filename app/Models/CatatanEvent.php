<?php

namespace App\Models;

use App\Enums\FasePerencanaan;
use Illuminate\Database\Eloquent\Model;

class CatatanEvent extends Model
{
    protected $fillable = [
        'catatan',
        'id_tanggal_pelaksanaan_kegiatan',
        'created_by',
        'fase_perencanaan'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));
    }

    protected $casts = [
        'fase_perencanaan' => FasePerencanaan::class,
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
