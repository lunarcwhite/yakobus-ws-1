<?php

namespace App\Models;

use App\Enums\StatusApprovalProposal;
use Illuminate\Database\Eloquent\Model;

class ApprovalProposal extends Model
{
    protected $table = 'approval_proposal';

    protected $fillable = [
        'id_program_kerja',
        'status_under_review',
        'stamp_waktu_under_review',
        'status_approved',
        'stamp_waktu_approved',
        'id_tanggal_pelaksanaan_kegiatan'
    ];

    protected $casts = [
        'status_under_review' => StatusApprovalProposal::class,
        'status_approved' => StatusApprovalProposal::class
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }
}
