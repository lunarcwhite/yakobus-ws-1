<?php

namespace App\Models;

use App\Enums\StatusCatatan;
use Illuminate\Database\Eloquent\Model;

class BalasanRevisiProgramKerja extends Model
{
    protected $table = 'balasan_revisi_program_kerja';

    protected $fillable = [
        'id_revisi_program_kerja',
        'catatan',
        'created_by',
        'status'
    ];

    protected $casts = [
        'status' => StatusCatatan::class,
    ];

    public function revisiProgramKerja()
    {
        return $this->belongsTo(RevisiProgramKerja::class, 'id_revisi_program_kerja', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
