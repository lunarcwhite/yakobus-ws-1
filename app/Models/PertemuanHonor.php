<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PertemuanHonor extends Model
{
    protected $table = 'pertemuan_honor';

    protected $fillable = [
        'id_honor',
        'tanggal_pertemuan',
    ];

    public function honor()
    {
        return $this->belongsTo(HonorEkskur::class, 'id_honor');
    }
}
