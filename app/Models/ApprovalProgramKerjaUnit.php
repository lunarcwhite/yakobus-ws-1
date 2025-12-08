<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalProgramKerjaUnit extends Model
{
    protected $table = 'organization';

    protected $fillable = [
        'nama_organization',
    ];

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'id_unit', 'id');
    }

    public function programKerja(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'id_organization', 'id');
    }
}
