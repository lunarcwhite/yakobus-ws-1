<?php

namespace App\Models;

use App\Enums\StatusCatatan;
use Illuminate\Database\Eloquent\Model;

class CatatanProgramKerja extends Model
{
    protected $table = 'catatan_program_kerja';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'catatan',
        'created_by',
        'status'
    ];

    protected $casts = [
        'status' => StatusCatatan::class,
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
