<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarMateri extends Model
{
    protected $fillable = [
        'id_program_kerja',
        'materi',
        'tujuan',
        'keterangan',
    ];

    /**
     * Get the programKerja that owns the DaftarMateri
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }
}
