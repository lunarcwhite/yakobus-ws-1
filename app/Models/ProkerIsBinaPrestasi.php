<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProkerIsBinaPrestasi extends Model
{
    protected $table = 'proker_is_bina_prestasis';

    protected $fillable = [
        'id_program_kerja',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    /**
     * Get the programKerja that owns the ProkerIsBinaPrestasi
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }
}
