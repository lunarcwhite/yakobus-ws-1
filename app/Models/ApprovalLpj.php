<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalLpj extends Model
{
    protected $table = 'approval_lpj';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja'));
    }

    protected $fillable = [
        'id_tgl_frekuensi',
        'status_lpj',
        'status_under_review',
        'stamp_waktu_under_review',
        'status_approved',
        'stamp_waktu_approved',
        'stamp_waktu_executive_director',
        'catatan',
    ];

    protected $casts = [
        'status_approved' => \App\Enums\StatusApprovalProposal::class,
    ];

    public function tanggalFrekuensi()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }
}
