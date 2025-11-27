<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarSDMBukanPanitia extends Model
{
    protected $table = 'daftar_sdm_bukan_panitias';

    protected $fillable = [
        'peran',
        'tugas',
        'id_program_kerja',
        'id_employee',
    ];

    /**
     * Get the programKerja that owns the DaftarSDMBukanPanitia
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja', 'id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }
}
