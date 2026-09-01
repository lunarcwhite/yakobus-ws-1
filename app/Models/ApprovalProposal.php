<?php

namespace App\Models;

use App\Enums\StatusApprovalProposal;
use Illuminate\Database\Eloquent\Model;

class ApprovalProposal extends Model
{
    use \App\Traits\HasReviewNotes;

    protected $table = 'approval_proposal';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'status_under_review',
        'stamp_waktu_under_review',
        'status_approved',
        'stamp_waktu_approved',
        'id_tanggal_pelaksanaan_kegiatan',
        'stamp_diajukan_ke_kepala_unit',
        'stamp_diapprove_kepala_unit'
    ];

    protected $casts = [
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

    public function revisiEvent()
    {
        return $this->hasMany(RevisiEvent::class, 'id_approval_proposal', 'id');
    }
}
