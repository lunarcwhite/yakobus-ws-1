<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanProgramKerja extends Model
{
    protected $table = 'catatan_program_kerja';

    protected $fillable = [
        'id_program_kerja',
        'catatan',
        'created_by',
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

enum StatusCatatan: int
{
    case AKTIF = 1;
    case TIDAK_AKTIF = 0;
}
