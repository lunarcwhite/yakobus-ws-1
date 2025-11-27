<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KlasifikasiKebutuhan extends Model
{
    protected $fillable = [
        'klasifikasi_kebutuhan',
    ];

    /**
     * Get all of the daftarKebutuhan for the KlasifikasiKebutuhan
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function daftarKebutuhan(): HasMany
    {
        return $this->hasMany(DaftarKebutuhan::class, 'id_klasifikasi_kebutuhan', 'id');
    }
}
