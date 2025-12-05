<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanHariPondasi extends Model
{
    protected $table = 'pj_foundation_days';

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'description',
    ];
}
