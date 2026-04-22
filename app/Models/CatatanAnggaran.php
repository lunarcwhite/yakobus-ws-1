<?php

namespace App\Models;

use App\Enums\StatusCatatan;
use Illuminate\Database\Eloquent\Model;

class CatatanAnggaran extends Model
{
    protected $fillable = [
        'id_anggaran_program_kerja',
        'catatan',
        'created_by',
        'status'
    ];

    protected $casts = [
        'status' => StatusCatatan::class,
    ];

    public function anggaranProgramKerja()
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran_program_kerja', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function balasanCatatanAnggaran()
    {
        return $this->hasMany(BalasanCatatanAnggaran::class, 'id_catatan_anggaran', 'id');
    }
}
