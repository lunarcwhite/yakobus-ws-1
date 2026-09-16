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
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'jumlah_honor',
        'keterangan',
        'bukti',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah_honor' => 'float',
    ];

    public function setNamaEmployeeAttribute($value): void
    {
        $this->attributes['nama_employee'] = $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null;
    }

    public function getWaktuPertemuanAttribute(): ?string
    {
        if (!$this->jam_mulai && !$this->jam_selesai) {
            return null;
        }

        $mulai = $this->jam_mulai ? substr((string) $this->jam_mulai, 0, 5) : '';
        $selesai = $this->jam_selesai ? substr((string) $this->jam_selesai, 0, 5) : '';

        if ($mulai && $selesai) {
            return "{$mulai} - {$selesai}";
        }

        return $mulai ?: $selesai;
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));

        static::saved(function ($model) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
            $orgId = $model->tanggalPelaksanaanKegiatan?->programKerja?->id_organization;
            $unitName = $model->tanggalPelaksanaanKegiatan?->programKerja?->organization?->nama_organization;

            $tanggal = $model->tanggal ? $model->tanggal->format('d M Y') : null;
            if ($model->jam_mulai && $model->jam_selesai) {
                $jamMulai = \Carbon\Carbon::parse($model->jam_mulai)->format('H:i');
                $jamSelesai = \Carbon\Carbon::parse($model->jam_selesai)->format('H:i');
                $tanggal .= " ({$jamMulai} - {$jamSelesai})";
            }

            $resolvedName = $model->employee?->nama ?? $model->nama_employee;
            $namaEmployee = $resolvedName !== null ? mb_strtoupper(trim($resolvedName), 'UTF-8') : null;

            $isEksternal = empty($model->id_employee) || ($model->employee?->isEksternal() ?? true);
            $jenisPelatih = $isEksternal ? 'Eksternal' : 'Internal';

            $payload = [
                'bulan' => $model->bulan,
                'id_employee' => $model->id_employee,
                'nama_employee' => $namaEmployee,
                'id_organization' => $orgId,
                'unit' => $unitName,
                'kegiatan' => $model->kegiatan,
                'fee' => $model->jumlah_honor,
                'source' => 'Non-Ekskur',
                'tanggal' => $tanggal,
                'transport' => empty($model->id_employee),
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                $payload['jenis_pelatih'] = $jenisPelatih;
            }

            $model->pengajuanHonor()->updateOrCreate([], $payload);
        });

        static::updated(function ($record) {
            if ($record->wasChanged('bukti')) {
                $oldFile = $record->getOriginal('bukti');

                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
            $record->pengajuanHonor()?->delete();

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
        $statusApproval = $this->pengajuanHonor?->status_approval ?? StatusApprovalProposal::DIAJUKAN;
        $submittedAt = $this->pengajuanHonor?->submitted_at;

        if ($statusApproval === StatusApprovalProposal::DIAJUKAN && $submittedAt !== null) {
            return false;
        }

        return in_array($statusApproval, [
            StatusApprovalProposal::DIAJUKAN,
            StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
            StatusApprovalProposal::DIREJECT_FINANCE,
        ]);
    }

    public function pengajuanHonor()
    {
        return $this->morphOne(PengajuanHonor::class, 'honorable');
    }

    public function getStatusApprovalAttribute()
    {
        return $this->pengajuanHonor?->status_approval;
    }

    public function getSubmittedAtAttribute()
    {
        return $this->pengajuanHonor?->submitted_at;
    }

    public function getApprovedAtAttribute()
    {
        return $this->pengajuanHonor?->approved_at;
    }

    public function getRejectedAtAttribute()
    {
        return $this->pengajuanHonor?->rejected_at;
    }

    public function getApprovedKuAtAttribute()
    {
        return $this->pengajuanHonor?->approved_ku_at;
    }

    public function getTransportAttribute()
    {
        return (bool) ($this->pengajuanHonor?->transport ?? false);
    }
}
