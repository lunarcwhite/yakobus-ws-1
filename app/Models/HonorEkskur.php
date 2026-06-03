<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HonorEkskur extends Model
{
    protected $table = 'honor';

    protected $fillable = [
        'bulan',
        'id_program_kerja',
        'id_employee',
        'unit',
        'ekstrakurikuler',
        'fee',
        'transport', // kalau ada id employee maka false, kalau tidak ada maka true
        'catatan',
        'link_absensi',
        // from ws2
        'nama_program_api',
        'guru_pendukung_api',
        'id_organization',
        'status_approval',
        'submitted_at',
        'approved_at',
        'rejected_at',
    ];

    protected $casts = [
        'status_approval' => \App\Enums\StatusApprovalProposal::class,
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'transport' => 'boolean',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function pertemuanHonor()
    {
        return $this->hasMany(PertemuanHonor::class, 'id_honor');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }
}
