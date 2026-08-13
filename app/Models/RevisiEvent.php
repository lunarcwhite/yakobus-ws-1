<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RevisiEvent extends Model
{
    protected $table = 'revisi_events';

    protected $fillable = [
        'id_approval_proposal',
        'keterangan_revisi',
        'id_user',
        'status_revisi'
    ];

    public function approvalProposal()
    {
        return $this->belongsTo(ApprovalProposal::class, 'id_approval_proposal');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function balasanRevisiEvent()
    {
        return $this->hasMany(BalasanRevisiEvent::class, 'id_revisi_event', 'id');
    }
}
