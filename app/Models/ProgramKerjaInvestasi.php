<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramKerjaInvestasi extends Model
{
    protected $fillable = [
        'id_program_kerja'
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }
}
