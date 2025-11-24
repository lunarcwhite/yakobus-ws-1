<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JabatanPanitia extends Model
{
    protected $fillable = [
        'jabatan',
    ];

    /**
     * Get all of the panitiaProgramKerja for the JabatanPanitia
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function panitiaProgramKerja()
    {
        return $this->hasMany(PanitiaProgramKerja::class, 'id_jabatan_panitia', 'id');
    }
}
