<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramKerjaInvestasi extends Model
{
    protected $fillable = [
        'id_program_kerja'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }
}
