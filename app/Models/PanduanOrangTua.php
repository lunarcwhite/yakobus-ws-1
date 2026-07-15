<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanduanOrangTua extends Model
{
    protected $table = 'panduan_orang_tua';

    protected $fillable = [
        'id_organization',
        'id_tahun_pelajaran',
        'nama_versi',
        'konten_json',
        'is_active',
    ];

    protected $casts = [
        'konten_json' => 'array',
        'is_active' => 'boolean',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    public function tahunPelajaran()
    {
        return $this->belongsTo(TahunPelajaran::class, 'id_tahun_pelajaran');
    }

    public function snapshots()
    {
        return $this->hasMany(PanduanOrangTuaSnapshot::class);
    }
}
