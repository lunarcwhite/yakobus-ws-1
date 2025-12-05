<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjadwalanHariLibur extends Model
{
    protected $table = 'pj_holidays';

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'description',
    ];
}
