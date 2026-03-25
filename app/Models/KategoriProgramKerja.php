<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriProgramKerja extends Model
{
    protected $fillable = [
        'kategori_program_kerja'
    ];

    public function programKerja(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'id_kategori_program_kerja', 'id');
    }
}
