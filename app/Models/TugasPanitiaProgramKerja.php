<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TugasPanitiaProgramKerja extends Model
{
    protected $fillable = [
        'id_panitia_program_kerja',
        'tugas'
    ];

    /**
     * Get the user that owns the TugasPanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function panitiaProgramKerja(): BelongsTo
    {
        return $this->belongsTo(PanitiaProgramKkerja::class, 'id_panitia_program_kerja', 'id');
    }
}
