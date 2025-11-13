<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaseAktifitas extends Model
{
    protected $fillable = [
        'fase',
    ];

    public function faseProgramKerja()
    {
        return $this->hasMany(FaseProgramKerja::class, 'id_fase_aktifitas');
    }
}
