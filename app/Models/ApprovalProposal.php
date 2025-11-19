<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalProposal extends Model
{
    protected $table = 'approval_proposal';

    protected $fillable = [
        'id_program_kerja',
        'status_proposal',
        'status_under_review',
        'stamp_waktu_under_review',
        'status_approved',
        'stamp_waktu_approved',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }
}
