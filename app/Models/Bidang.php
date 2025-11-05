<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bidang extends Model
{
    protected $table = 'bidang';

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function unit()
    {
        return $this->belongsTo(Organization::class, 'id_unit', 'id');
    }

    public function tahunPelajaran()
    {
        return $this->belongsTo(TahunPelajaran::class, 'tahun_pelajaran_id', 'id');
    }
}
