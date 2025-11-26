<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AktorPanitiaProgramKerja extends Model
{
    protected $table = 'aktor_panitia_program_kerjas';

    protected $fillable = [
        'id_employee',
        'id_panitia_program_kerja',
        'sumber'
    ];

    /**
     * Get the user that owns the AktorPanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function panitiaProgramKerja(): BelongsTo
    {
        return $this->belongsTo(PanitiaProgramKerja::class, 'id_panitia_program_kerja', 'id');
    }

    /**
     * Get the employee that owns the AktorPanitiaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }
}
