<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeranPanitia extends Model
{
    protected $table = 'peran_panitias';
    
    protected $fillable = [
        'peran_panitia',
    ];

    /**
     * Get all of the panitiaProgramKerja for the JabatanPanitia
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function panitiaProgramKerja()
    {
        return $this->hasMany(PanitiaProgramKerja::class, 'id_peran_panitia', 'id');
    }
}
