<?php

namespace App\Models;

use App\Enums\StatusCatatan;
use Illuminate\Database\Eloquent\Model;

class BalasanCatatanAnggaran extends Model
{
    protected $fillable = [
        'id_catatan_anggaran',
        'catatan',
        'created_by',
        'status'
    ];

    protected $casts = [
        'status' => StatusCatatan::class,
    ];

    public function catatanAnggaran()
    {
        return $this->belongsTo(CatatanAnggaran::class, 'id_catatan_anggaran', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
