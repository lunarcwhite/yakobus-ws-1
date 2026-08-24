<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanduanOrangTua extends Model
{
    protected $table = 'panduan_orang_tua';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(column: 'id_tahun_pelajaran'));
    }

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
