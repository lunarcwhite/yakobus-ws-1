<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outcome extends Model
{
    protected $table = 'outcome';

    protected $fillable = ['id_program_kerja', 'kode_outcome', 'keterangan', 'outcome'];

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
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function indikatorOutcome(): HasMany
    {
        return $this->hasMany(IndikatorOutcome::class, 'id_outcome', 'id');
    }
}
