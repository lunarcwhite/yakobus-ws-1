<?php

namespace App\Models;
 
use App\Enums\StatusCatatan;
use Illuminate\Database\Eloquent\Model;
 
class CatatanPengajuanPencairanAnggaran extends Model
{
    protected $fillable = [
        'id_pencairan_anggaran',
        'catatan',
        'created_by',
        'status'
    ];
 
    protected $casts = [
        'status' => StatusCatatan::class,
    ];
 
    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }
 
    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
