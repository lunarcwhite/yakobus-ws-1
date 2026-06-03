<?php

namespace App\Models;

use App\Enums\StatusApprovalProposal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HonorNonEkskur extends Model
{
    protected $table = 'rincian_honor';

    protected $fillable = [
        'bulan',
        'kegiatan',
        'id_tanggal_pelaksanaan_kegiatan',
        'id_anggaran_program_kerja',
        'id_employee',
        'nama_employee',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_honor',
        'transport',
        'keterangan',
        'bukti',
        'status_approval',
        'submitted_at',
        'approved_at',
        'rejected_at',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'jumlah_honor' => 'float',
        'transport' => 'boolean',
        'status_approval' => StatusApprovalProposal::class,
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updated(function ($record) {
            if ($record->wasChanged('bukti')) {
                $oldFile = $record->getOriginal('bukti');

                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->bukti && Storage::disk('public')->exists($record->bukti)) {
                Storage::disk('public')->delete($record->bukti);
            }
        });
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function anggaranProgramKerja()
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran_program_kerja');
    }

    public function catatanRincianHonor()
    {
        return $this->hasMany(CatatanRincianHonor::class, 'id_rincian_honor', 'id');
    }

    public function isCanEdit(): bool
    {
        if ($this->status_approval === StatusApprovalProposal::DIAJUKAN && $this->submitted_at !== null) {
            return false;
        }

        return in_array($this->status_approval, [
            StatusApprovalProposal::DIAJUKAN,
            StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
            StatusApprovalProposal::DIREJECT_FINANCE,
        ]);
    }
}
