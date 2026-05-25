<?php

namespace App\Models;

use App\Enums\StatusApprovalPencairanAnggaran;
use Illuminate\Database\Eloquent\Model;

class RincianHonor extends Model
{
    protected $table = 'rincian_honor';

    protected $fillable = [
        'bulan',
        'kegiatan',
        'id_tanggal_pelaksanaan_kegiatan',
        'id_employee',
        'nama_employee',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_honor',
        'keterangan',
        'bukti',
        'status_approval',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'jumlah_honor' => 'float',
        'status_approval' => StatusApprovalPencairanAnggaran::class,
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }
}
