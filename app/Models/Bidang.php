<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;

class Bidang extends Model
{
   

    protected $table = 'bidang';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(column: 'tahun_pelajaran_id'));
    }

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
