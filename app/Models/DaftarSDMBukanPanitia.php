<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarSDMBukanPanitia extends Model
{
    protected $table = 'daftar_sdm_bukan_panitias';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));
    }

    protected $fillable = [
        'peran',
        'id_program_kerja',
        'id_tgl_event',
        'tugas'
    ];

    /**
     * Get the programKerja that owns the DaftarSDMBukanPanitia
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event', 'id');
    }

    public function aktorSdmBukanPanitia()
    {
        return $this->hasMany(AktorSdmBukanPanitia::class, 'id_daftar_sdm_bukan_panitia', 'id');
    }
}
