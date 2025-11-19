<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalLpj extends Model
{
    protected $table = 'approval_lpj';

    protected $fillable = [
        'id_bulan_pelaporan_lpj',
        'status_lpj',
        'status_under_review',
        'stamp_waktu_under_review',
        'status_approved',
        'stamp_waktu_approved',
    ];

    public function bulan_pelaporan_lpj()
    {
        return $this->belongsTo(BulanPelaporanLpj::class, 'id_bulan_pelaporan_lpj');
    }
}
