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
        'jenis_pelatih',
        'id_organization',
        'unit',
        'kegiatan',
        'fee',
        'is_alternate',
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
        'is_alternate' => 'boolean',
        'fee' => 'float',
        'total_amount' => 'float',
    ];

    public function setNamaEmployeeAttribute($value): void
    {
        $this->attributes['nama_employee'] = $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null;
    }

    public function getWaktuPertemuanAttribute(): ?string
    {
        if ($this->honorable && method_exists($this->honorable, 'getWaktuPertemuanAttribute')) {
            $waktu = $this->honorable->waktu_pertemuan;
            if ($waktu) {
                return $waktu;
            }
        }

        $mulai = $this->honorable?->jam_mulai;
        $selesai = $this->honorable?->jam_selesai;

        if ($mulai || $selesai) {
            $m = $mulai ? substr((string) $mulai, 0, 5) : '';
            $s = $selesai ? substr((string) $selesai, 0, 5) : '';
            return ($m && $s) ? "{$m} - {$s}" : ($m ?: $s);
        }

        if ($this->tanggal && preg_match('/\((.*?)\)/', $this->tanggal, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(customCallback: function ($builder, $currentId) {
            static $schemaFlags = null;
            if ($schemaFlags === null) {
                $schemaFlags = [
                    'hasRincian' => \Illuminate\Support\Facades\Schema::hasTable('rincian_honor') && \Illuminate\Support\Facades\Schema::hasTable('tanggal_pelaksanaan_kegiatan') && \Illuminate\Support\Facades\Schema::hasTable('program_kerja'),
                    'hasHonor' => \Illuminate\Support\Facades\Schema::hasTable('honor') && \Illuminate\Support\Facades\Schema::hasTable('program_kerja'),
                    'hasTahun' => \Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'tahun'),
                ];
            }

            $hasRincian = $schemaFlags['hasRincian'];
            $hasHonor = $schemaFlags['hasHonor'];

            $currentTp = \App\Models\TahunPelajaran::current();
            $startYear = $currentTp ? $currentTp->getStartYear() : null;
            $endYear = $currentTp ? $currentTp->getEndYear() : null;

            $builder->where(function ($q) use ($currentId, $startYear, $endYear, $hasRincian, $hasHonor, $schemaFlags) {
                $hasBranch = false;

                if ($hasRincian) {
                    $q->where(function ($sub) use ($currentId) {
                        $sub->where('honorable_type', \App\Models\HonorNonEkskur::class)
                            ->whereHasMorph('honorable', [\App\Models\HonorNonEkskur::class], function ($hQuery) use ($currentId) {
                                $hQuery->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($pkQuery) use ($currentId) {
                                    $pkQuery->where('program_kerja.id_tahun_pelajaran', $currentId);
                                });
                            });
                    });
                    $hasBranch = true;
                }

                if ($hasHonor) {
                    $closure = function ($sub) use ($currentId) {
                        $sub->where('honorable_type', \App\Models\HonorEkskur::class)
                            ->whereHasMorph('honorable', [\App\Models\HonorEkskur::class], function ($hQuery) use ($currentId) {
                                $hQuery->whereHas('programKerja', function ($pkQuery) use ($currentId) {
                                    $pkQuery->where('program_kerja.id_tahun_pelajaran', $currentId);
                                });
                            });
                    };

                    if ($hasBranch) {
                        $q->orWhere($closure);
                    } else {
                        $q->where($closure);
                        $hasBranch = true;
                    }
                }

                if ($startYear && $endYear && $schemaFlags['hasTahun']) {
                    $closure = function ($sub) use ($startYear, $endYear) {
                        $sub->where(function ($typeQ) {
                            $typeQ->whereNull('honorable_type')
                                ->orWhereNotIn('honorable_type', [
                                    \App\Models\HonorNonEkskur::class,
                                    \App\Models\HonorEkskur::class,
                                ]);
                        })->where(function ($yearQuery) use ($startYear, $endYear) {
                            $yearQuery->where(function ($w) use ($startYear) {
                                $w->where('tahun', $startYear)
                                  ->whereIn('bulan', ['7', '8', '9', '10', '11', '12', 7, 8, 9, 10, 11, 12]);
                            })->orWhere(function ($w) use ($endYear) {
                                $w->where('tahun', $endYear)
                                  ->whereIn('bulan', ['1', '2', '3', '4', '5', '6', 1, 2, 3, 4, 5, 6]);
                            });
                        });
                    };

                    if ($hasBranch) {
                        $q->orWhere($closure);
                    } else {
                        $q->where($closure);
                        $hasBranch = true;
                    }
                }
            });
        }));

        static::saving(function ($model) {
            if ($model->nama_employee !== null) {
                $model->nama_employee = mb_strtoupper(trim($model->nama_employee), 'UTF-8');
            }

            $feeTransportVal = \Illuminate\Support\Facades\Schema::hasTable('fee_transports') ? (\App\Models\FeeTransport::first()?->jumlah ?? 60000) : 60000;

            if ($model->source === 'Non-Ekskur') {
                $model->total_amount = ($model->fee) + ($model->transport ? $feeTransportVal : 0);
            } elseif (in_array($model->source, ['Ekskur', 'Bina Prestasi Akademik', 'Bina Prestasi Non-Akademik', 'Pendalaman Materi', 'Bimbingan Khusus'], true)) {
                if (! $model->isDirty('fee') && $model->honorable) {
                    $model->fee = $model->honorable->fee ?? ($model->fee ?: 0);
                }
                $model->total_amount = ($model->fee) + ($model->transport ? $feeTransportVal : 0);
            }

            if ($model->isDirty('bulan') && filled($model->bulan)) {
                $model->bulan = (string) $model->bulan;
                if (!$model->isDirty('tahun')) {
                    $currentTp = \App\Models\TahunPelajaran::current();
                    $startYear = $currentTp ? $currentTp->getStartYear() : now()->year;
                    $endYear = $currentTp ? $currentTp->getEndYear() : (now()->year + 1);
                    $model->tahun = ((int) $model->bulan >= 7) ? $startYear : $endYear;
                }
            } elseif ($model->isDirty('approved_ku_at') && filled($model->approved_ku_at)) {
                $approvedKuDate = \Carbon\Carbon::parse($model->approved_ku_at);
                $model->bulan = (string) \App\Enums\Bulan::getTargetMonthForDate($approvedKuDate);
                $model->tahun = \App\Enums\Bulan::getTargetYearForDate($approvedKuDate);
            } elseif (filled($model->bulan)) {
                if (!$model->tahun) {
                    $currentTp = \App\Models\TahunPelajaran::current();
                    $startYear = $currentTp ? $currentTp->getStartYear() : now()->year;
                    $endYear = $currentTp ? $currentTp->getEndYear() : (now()->year + 1);
                    $model->tahun = ((int) $model->bulan >= 7) ? $startYear : $endYear;
                }
            } elseif ($model->approved_ku_at) {
                $approvedKuDate = \Carbon\Carbon::parse($model->approved_ku_at);
                $model->bulan = (string) \App\Enums\Bulan::getTargetMonthForDate($approvedKuDate);
                $model->tahun = \App\Enums\Bulan::getTargetYearForDate($approvedKuDate);
            } elseif ($model->honorable && isset($model->honorable->bulan) && filled($model->honorable->bulan)) {
                $model->bulan = (string) $model->honorable->bulan;
                if (!$model->tahun) {
                    $currentTp = \App\Models\TahunPelajaran::current();
                    $startYear = $currentTp ? $currentTp->getStartYear() : now()->year;
                    $endYear = $currentTp ? $currentTp->getEndYear() : (now()->year + 1);
                    $model->tahun = ((int) $model->bulan >= 7) ? $startYear : $endYear;
                }
            } elseif (in_array($model->source, ['Bina Prestasi Akademik', 'Bina Prestasi Non-Akademik', 'Pendalaman Materi', 'Bimbingan Khusus'], true)) {
                throw new \RuntimeException("Pengajuan honor {$model->source} untuk '" . ($model->nama_employee ?? 'Pelatih') . "' dibatalkan: Tanggal persetujuan Kepala Unit (approved_ku_at) tidak ditemukan atau belum disetujui.");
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

            // Sync fee to honorable model if changed
            if ($model->wasChanged('fee') && $model->honorable) {
                if ($model->source === 'Non-Ekskur') {
                    if ((float) $model->honorable->jumlah_honor !== (float) $model->fee) {
                        $model->honorable()->update(['jumlah_honor' => $model->fee]);
                    }
                } else {
                    if ((float) $model->honorable->fee !== (float) $model->fee) {
                        $model->honorable()->update(['fee' => $model->fee]);
                    }
                }
                \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
            }

            $model->clearBudgetCache();
            \Illuminate\Support\Facades\Cache::forget('badge_approval_honor_keuangan');
            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
            if ($model->source === 'Bina Prestasi Akademik') {
                \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
            } elseif ($model->source === 'Bina Prestasi Non-Akademik') {
                \App\Utils\Cache\CacheStd::incrementBinaPrestasiNonAkademikHonorCacheVersion();
            } elseif ($model->source === 'Pendalaman Materi') {
                \App\Utils\Cache\CacheStd::incrementPendalamanMateriHonorCacheVersion();
            } elseif ($model->source === 'Bimbingan Khusus') {
                \App\Utils\Cache\CacheStd::incrementBimbinganKhususHonorCacheVersion();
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
            \Illuminate\Support\Facades\Cache::forget('badge_approval_honor_keuangan');
            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
            if ($model->source === 'Bina Prestasi Akademik') {
                \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
            } elseif ($model->source === 'Bina Prestasi Non-Akademik') {
                \App\Utils\Cache\CacheStd::incrementBinaPrestasiNonAkademikHonorCacheVersion();
            } elseif ($model->source === 'Pendalaman Materi') {
                \App\Utils\Cache\CacheStd::incrementPendalamanMateriHonorCacheVersion();
            } elseif ($model->source === 'Bimbingan Khusus') {
                \App\Utils\Cache\CacheStd::incrementBimbinganKhususHonorCacheVersion();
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

    /**
     * Tentukan apakah pengajuan honor ini berkategori Eksternal (OUT).
     * Menghormati jenis_pelatih dari WS-2 jika ada ('Eksternal' vs 'Internal').
     * Fallback ke master pegawai (PKS / PKH) atau null employee.
     */
    public function isEksternal(): bool
    {
        if (filled($this->jenis_pelatih)) {
            return strcasecmp(trim($this->jenis_pelatih), 'Eksternal') === 0;
        }

        $emp = $this->employee ?? $this->rekapHonorPerOrang?->employee;
        $empId = $this->id_employee ?? $this->rekapHonorPerOrang?->id_employee;

        if (empty($empId)) {
            return true;
        }

        return $emp?->isEksternal() ?? true;
    }

    /**
     * Tentukan apakah pengajuan honor ini berkategori Internal (IN).
     */
    public function isInternal(): bool
    {
        return !$this->isEksternal();
    }
}
