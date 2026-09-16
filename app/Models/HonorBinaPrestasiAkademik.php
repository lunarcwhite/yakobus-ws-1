<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HonorBinaPrestasiAkademik extends Model
{
    protected $table = 'honor_bina_prestasi_akademik';

    protected $fillable = [
        'monitoring_id',
        'bp_id',
        'bp_kelas_id',
        'unit_api_id',
        'id_organization',
        'id_employee',
        'pelatih_id',
        'jenis_pelatih',
        'nama_pelatih',
        'nama_kegiatan',
        'nama_kelas',
        'tanggal_pertemuan',
        'bulan',
        'fee',
        'link_absensi',
        'api_approval_status',
        'catatan_reject_api',
        'jam_mulai',
        'jam_selesai',
    ];

    protected $casts = ['tanggal_pertemuan' => 'date', 'fee' => 'float'];

    public function setNamaPelatihAttribute($value): void
    {
        $this->attributes['nama_pelatih'] = $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null;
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
        static::saved(function (self $model) {
            $resolvedName = $model->employee?->nama ?? \App\Utils\Honor\CoachNameParser::clean($model->nama_pelatih);
            $namaEmployee = $resolvedName !== null ? mb_strtoupper(trim($resolvedName), 'UTF-8') : null;

            $payload = [
                'bulan' => $model->bulan,
                'id_employee' => $model->id_employee,
                'nama_employee' => $namaEmployee,
                'id_organization' => $model->id_organization,
                'unit' => $model->organization?->nama_organization,
                'kegiatan' => $model->nama_kegiatan,
                'fee' => $model->fee,
                'source' => 'Bina Prestasi Akademik',
                'tanggal' => $model->tanggal_pertemuan?->format('d M Y'),
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                $payload['jenis_pelatih'] = $model->jenis_pelatih;
            }

            $model->pengajuanHonor()->updateOrCreate([], $payload);
            \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
        });

        static::deleted(function (self $model) {
            $model->pengajuanHonor()?->delete();
            \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
        });
    }

    public function pengajuanHonor()
    {
        return $this->morphOne(PengajuanHonor::class, 'honorable');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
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

    public function getCatatanAttribute()
    {
        return $this->pengajuanHonor?->catatan;
    }
}
