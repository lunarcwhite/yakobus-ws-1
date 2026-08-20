<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\StatusApprovalProposal;

class PengajuanHonor extends Model
{
    protected $table = 'pengajuan_honors';

    protected $fillable = [
        'honorable_id',
        'honorable_type',
        'bulan',
        'id_employee',
        'nama_employee',
        'id_organization',
        'unit',
        'kegiatan',
        'fee',
        'transport',
        'total_amount',
        'status_approval',
        'submitted_at',
        'approved_at',
        'rejected_at',
        'approved_ku_at',
        'tahun',
        'catatan',
        'source',
        'tanggal',
        'rekap_honor_per_orang_id',
    ];

    protected $casts = [
        'status_approval' => StatusApprovalProposal::class,
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'approved_ku_at' => 'datetime',
        'tahun' => 'integer',
        'transport' => 'boolean',
        'fee' => 'float',
        'total_amount' => 'float',
    ];

    public function setNamaEmployeeAttribute($value): void
    {
        $this->attributes['nama_employee'] = $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null;
    }

    protected static function booted()
    {
        static::saving(function ($model) {
            if ($model->nama_employee !== null) {
                $model->nama_employee = mb_strtoupper(trim($model->nama_employee), 'UTF-8');
            }

            $feeTransportVal = \App\Models\FeeTransport::first()?->jumlah ?? 60000;

            if ($model->source === 'Non-Ekskur') {
                $model->total_amount = ($model->fee) + ($model->transport ? $feeTransportVal : 0);
            } elseif (in_array($model->source, ['Ekskur', 'Bina Prestasi Akademik', 'Bina Prestasi Non-Akademik'], true)) {
                $model->fee = $model->honorable?->fee ?? 0;
                $model->total_amount = $model->fee + ($model->transport ? $feeTransportVal : 0);
            }

            if (in_array($model->source, ['Bina Prestasi Akademik', 'Bina Prestasi Non-Akademik'], true) && $model->honorable?->tanggal_pertemuan) {
                $meetingDate = \Carbon\Carbon::parse($model->honorable->tanggal_pertemuan);
                $model->bulan = (string) $meetingDate->month;
                $model->tahun = $meetingDate->year;

                return;
            }

            if ($model->approved_ku_at) {
                $approvedKuDate = \Carbon\Carbon::parse($model->approved_ku_at);
                $model->bulan = (string) \App\Enums\Bulan::getTargetMonthForDate($approvedKuDate);
                $model->tahun = \App\Enums\Bulan::getTargetYearForDate($approvedKuDate);
            } else {
                if ($model->honorable && isset($model->honorable->bulan)) {
                    $model->bulan = (string) $model->honorable->bulan;
                }
                
                $fallbackYear = null;
                if ($model->submitted_at) {
                    $fallbackYear = $model->submitted_at->year;
                } elseif ($model->honorable) {
                    $meetingDate = $model->honorable->tanggal ?? $model->honorable->tanggal_mulai ?? $model->honorable->tanggal_pertemuan ?? null;
                    if ($meetingDate) {
                        $fallbackYear = \Carbon\Carbon::parse($meetingDate)->year;
                    }
                }
                $model->tahun = $fallbackYear ?? now()->year;
            }
        });

        static::saved(function ($model) {
            if ($model->wasChanged('rekap_honor_per_orang_id') || $model->wasChanged('total_amount') || $model->wasRecentlyCreated) {
                $currentParent = $model->rekap_honor_per_orang_id ? \App\Models\RekapHonorPerOrang::find($model->rekap_honor_per_orang_id) : null;
                if ($currentParent) {
                    $currentParent->update([
                        'total_honor' => (float) $currentParent->pengajuanHonor()->sum('total_amount')
                    ]);
                }
                if ($model->wasChanged('rekap_honor_per_orang_id') && $model->getOriginal('rekap_honor_per_orang_id')) {
                    $oldParent = \App\Models\RekapHonorPerOrang::find($model->getOriginal('rekap_honor_per_orang_id'));
                    if ($oldParent) {
                        $oldParent->update([
                            'total_honor' => (float) $oldParent->pengajuanHonor()->sum('total_amount')
                        ]);
                    }
                }
            }

            // Sync bulan to honorable model if they differ
            if ($model->wasChanged('bulan') && $model->honorable) {
                if ($model->honorable->bulan != $model->bulan) {
                    $model->honorable()->update(['bulan' => $model->bulan]);
                }
            }

            $model->clearBudgetCache();
            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
            if ($model->source === 'Bina Prestasi Akademik') {
                \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
            }
        });

        static::deleted(function ($model) {
            $parent = $model->rekap_honor_per_orang_id ? \App\Models\RekapHonorPerOrang::find($model->rekap_honor_per_orang_id) : null;
            if ($parent) {
                $parent->update([
                    'total_honor' => (float) $parent->pengajuanHonor()->sum('total_amount')
                ]);
            }

            $model->clearBudgetCache();
            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
            if ($model->source === 'Bina Prestasi Akademik') {
                \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
            }
        });
    }

    public function clearBudgetCache()
    {
        if ($this->honorable_type === 'App\Models\HonorNonEkskur') {
            $honorable = $this->honorable;
            if ($honorable) {
                $anggaran = $honorable->anggaranProgramKerja;
                if ($anggaran && $anggaran->id_program_kerja) {
                    $progKerja = $anggaran->programKerja;
                    if ($progKerja && $progKerja->id_organization) {
                        \App\Utils\Cache\CacheStd::clearProgramKerjaCache(
                            $progKerja->id_organization,
                            $progKerja->id_tahun_pelajaran
                        );
                    }
                }
            }
        }
    }

    /**
     * Get the owning honorable model (HonorEkskur or HonorNonEkskur).
     */
    public function honorable()
    {
        return $this->morphTo();
    }

    /**
     * Get the employee associated with the honor.
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    /**
     * Get the organization/unit associated with the honor.
     */
    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    /**
     * Get the rekap honor per orang that this pengajuan belongs to.
     */
    public function rekapHonorPerOrang()
    {
        return $this->belongsTo(RekapHonorPerOrang::class, 'rekap_honor_per_orang_id');
    }
}
