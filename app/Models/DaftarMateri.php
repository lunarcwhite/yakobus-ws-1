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
        'id_output_outcome',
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

    /**
     * Get the outputOutcome that owns the DaftarMateri
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function outputOutcome(): BelongsTo
    {
        return $this->belongsTo(OutputOutcome::class, 'id_output_outcome', 'id');
    }
}
