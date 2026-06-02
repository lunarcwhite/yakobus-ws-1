<?php

namespace App\Models;

use App\Enums\StatusCatatan;
use Illuminate\Database\Eloquent\Model;

class CatatanRincianHonor extends Model
{
    protected $table = 'catatan_rincian_honors';

    protected $fillable = [
        'id_rincian_honor',
        'catatan',
        'created_by',
        'status'
    ];

    protected $casts = [
        'status' => StatusCatatan::class,
    ];

    public function rincianHonor()
    {
        return $this->belongsTo(HonorNonEkskur::class, 'id_rincian_honor', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
