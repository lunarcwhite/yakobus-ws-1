<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanduanOrangTuaSnapshot extends Model
{
    protected $fillable = [
        'panduan_orang_tua_id',
        'konten_json',
        'label',
        'tipe',
    ];

    protected $casts = [
        'konten_json' => 'array',
    ];

    public function panduanOrangTua()
    {
        return $this->belongsTo(PanduanOrangTua::class);
    }
}
