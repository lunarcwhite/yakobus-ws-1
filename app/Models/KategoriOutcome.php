<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriOutcome extends Model
{
    protected $fillable = [
        'kategori_outcome',
        'id_statis',
        'id_pj_categories'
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

    public function penjadwalanKategori(): BelongsTo
    {
        return $this->belongsTo(PenjadwalanKategori::class, 'id_pj_categories', 'id');
    }
}
