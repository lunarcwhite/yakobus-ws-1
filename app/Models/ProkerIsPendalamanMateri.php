<?php

namespace App\Models;

use App\Models\Scopes\ActiveTahunPelajaranScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProkerIsPendalamanMateri extends Model
{
    protected $table = 'proker_is_pendalaman_materis';

    protected $fillable = [
        'id_program_kerja',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new ActiveTahunPelajaranScope('programKerja'));
    }

    /**
     * Get the programKerja that owns the ProkerIsPendalamanMateri
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }
}
