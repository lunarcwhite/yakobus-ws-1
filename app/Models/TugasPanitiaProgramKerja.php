<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TugasPanitiaProgramKerja extends Model
{
    protected $fillable = [
        'tugas',
        'tools',
        'id_panitia_program_kerja'
    ];

    /**
     * Get the panitiaProgramKerja that owns the TugasPanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function panitiaProgramKerja(): BelongsTo
    {
        return $this->belongsTo(PanitiaProgramKerja::class, 'id_panitia_program_kerja', 'id');
    }
}
