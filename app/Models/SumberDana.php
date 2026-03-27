<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SumberDana extends Model
{
    protected $fillable = [
        'sumber_dana',
        'slug'
    ];

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, 'id_sumber_dana', 'id');
    }

    public function scopeUnitSma($query)
    {
        return $query->whereNot('sumber_dana', 'Edu Fair');
    }
}
