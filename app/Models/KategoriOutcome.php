<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriOutcome extends Model
{
    protected $fillable = [
        'kategori_outcome',
        'id_statis'
    ];

    /**
     * Get all of the programKerja for the KategoriOutcome
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function programKerja(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'id_kategori_outcome', 'id');
    }
}
