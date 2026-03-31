<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PanitiaProgramKerja extends Model
{
    protected $fillable = [
        'id_peran_panitia',
        'id_program_kerja',
        'id_tanggal_pelaksanaan_kegiatan',
    ];

    /**
     * Get the programKerja that owns the PanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get the jabatanPanitia that owns the PanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function peranPanitia(): BelongsTo
    {
        return $this->belongsTo(PeranPanitia::class, 'id_peran_panitia', 'id');
    }

    /**
     * Get all of the aktorPanitiaProgramKerja for the PanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function aktorPanitiaProgramKerja(): HasMany
    {
        return $this->hasMany(AktorPanitiaProgramKerja::class, 'id_panitia_program_kerja', 'id');
    }

    /**
     * Get all of the tugasPanitiaProgramKerja for the PanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function tugasPanitiaProgramKerja(): HasMany
    {
        return $this->hasMany(TugasPanitiaProgramKerja::class, 'id_panitia_program_kerja', 'id');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }
}
