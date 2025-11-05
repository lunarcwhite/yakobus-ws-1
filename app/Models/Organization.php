<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $table = 'organization';

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'id_unit', 'id');
    }
}
