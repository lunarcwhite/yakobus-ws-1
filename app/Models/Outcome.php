<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outcome extends Model
{
    protected $table = 'outcome';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'kode_outcome',
        'keterangan',
        'outcome',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function outputOutcome()
    {
        return $this->hasMany(OutputOutcome::class, 'id_outcome');
    }

    /**
     * Get all of the indikatorOutcome for the Outcome
     */
    public function indikatorOutcome(): HasMany
    {
        return $this->hasMany(IndikatorOutcome::class, 'id_outcome', 'id');
    }
}
