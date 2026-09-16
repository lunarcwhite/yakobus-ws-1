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
        'link_absensi',
        // from ws2
        'nama_program_api',
        'guru_pendukung_api',
        'id_organization',
        'tanggal_pertemuan',
        'monitoring_id',
        'api_approval_status',
        'catatan_reject_api',
        'pelatih_id',
        'jenis_pelatih',
        'jam_mulai',
        'jam_selesai',
    ];

    protected $casts = [
        'fee' => 'float',
        'tanggal_pertemuan' => 'date',
    ];

    public function setGuruPendukungApiAttribute($value): void
    {
        $this->attributes['guru_pendukung_api'] = $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null;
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

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));

        static::saved(function ($model) {
            $tanggal = $model->tanggal_pertemuan ? \Carbon\Carbon::parse($model->tanggal_pertemuan)->format('d M Y') : null;
            $resolvedName = $model->employee?->nama ?? \App\Utils\Honor\CoachNameParser::clean($model->guru_pendukung_api);
            $namaEmployee = $resolvedName !== null ? mb_strtoupper(trim($resolvedName), 'UTF-8') : null;

            $payload = [
                'bulan' => $model->bulan,
                'id_employee' => $model->id_employee,
                'nama_employee' => $namaEmployee,
                'id_organization' => $model->id_organization,
                'unit' => $model->unit ?? $model->organization?->nama_organization,
                'kegiatan' => $model->ekstrakurikuler,
                'fee' => $model->fee,
                'source' => 'Ekskur',
                'tanggal' => $tanggal,
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                $payload['jenis_pelatih'] = $model->jenis_pelatih;
            }

            $model->pengajuanHonor()->updateOrCreate([], $payload);

            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
        });

        static::deleted(function ($model) {
            $model->pengajuanHonor()?->delete();
            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
        });
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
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

    public function getCatatanAttribute()
    {
        return $this->pengajuanHonor?->catatan;
    }
}
