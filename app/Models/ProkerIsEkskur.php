<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProkerIsEkskur extends Model
{
    protected $fillable = [
        'id_program_kerja'
    ];

    /**
     * Get the programKerja that owns the ProkerIsEkskur
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }
}
