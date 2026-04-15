<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuartalDate extends Model
{
    protected $fillable = [
        'nama_quartal',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_active'
    ];
}
