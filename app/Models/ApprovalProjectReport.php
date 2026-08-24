<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalProjectReport extends Model
{
    protected $table = 'approval_project_report';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'status_report',
        'status_under_review',
        'stamp_waktu_under_review',
        'status_approved',
        'stamp_waktu_approved',
        'stamp_waktu_diajukan',
        'stamp_waktu_diapprove_kepala_unit',
        'stamp_waktu_rejected_kepala_unit',
        'stamp_waktu_diajukan_ke_plh',
        'stamp_waktu_diapprove_plh',
        'stamp_waktu_rejected_plh',
        'catatan',
    ];

    protected $casts = [
        'status_approved' => \App\Enums\StatusApproval::class,
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }
}
