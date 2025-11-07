<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RevisiProgramKerja extends Model
{
    protected $table = 'revisi_program_kerja';

    protected $fillable = [
        'id_program_kerja',
        'bagian_yang_perlu_direvisi',
        'keterangan_revisi',
        'status_revisi',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }
}
