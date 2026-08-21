<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarMateri extends Model
{
    protected $fillable = [
        'id_program_kerja',
        'id_output_outcome',
        'keterangan',
        'materi',
        'id_tanggal_pelaksanaan_kegiatan',
        'deskripsi'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));
    }

    /**
     * Get the programKerja that owns the DaftarMateri
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get the outputOutcome that owns the DaftarMateri
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function outputOutcome(): BelongsTo
    {
        return $this->belongsTo(OutputOutcome::class, 'id_output_outcome', 'id');
    }

    public function tujuanMateri()
    {
        return $this->hasMany(TujuanMateri::class, 'id_daftar_materi', 'id');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function rundownEvent()
    {
        return $this->hasMany(RundownEvent::class, 'id_daftar_materi');
    }
}
