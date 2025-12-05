<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TujuanStrategis extends Model
{
    protected $fillable = [
        'tujuan_strategis',
    ];

    /**
     * Get all of the programKerja for the TujuanStrategis
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function programKerja(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'id_tujuan_strategis', 'id');
    }
}
