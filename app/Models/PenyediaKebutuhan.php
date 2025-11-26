<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenyediaKebutuhan extends Model
{
    protected $fillable = [
        'penyedia_kebutuhan',
    ];

    /**
     * Get all of the comments for the PenyediaKebutuhan
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function daftarKebutuhan(): HasMany
    {
        return $this->hasMany(DaftarKebutuhan::class, 'id_penyedia_kebutuhan', 'id');
    }
}
