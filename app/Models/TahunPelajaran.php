<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunPelajaran extends Model
{
    protected $table = 'tahun_pelajaran';

    protected $fillable = [
        'tahun_pelajaran',
    ];

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'tahun_pelajaran_id', 'id');
    }
}
