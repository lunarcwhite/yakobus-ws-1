<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BudgetPhaseCalculator
{
    /**
     * Menghitung total anggaran fase Desain untuk sebuah TanggalPelaksanaanKegiatan.
     * Mengambil dari UpdateAnggaranProgramKerja (backup) jika ada,
     * jika tidak ada menggunakan AnggaranProgramKerja.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @param bool $excludeBos
     * @return float
     */
    public static function getDesignBudget($event, bool $excludeBos = true, bool $onlyBos = false): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $backupQuery = \App\Models\UpdateAnggaranProgramKerja::where('id_tgl_event', $eventId);
        if ($onlyBos) {
            $backupQuery->whereIn('id_sumber_dana', function ($q) {
                $q->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        } elseif ($excludeBos) {
            $backupQuery->where(function ($w) {
                $w->whereNull('id_sumber_dana')
                  ->orWhereNotIn('id_sumber_dana', function ($q) {
                      $q->select('id')->from('sumber_danas')->where('slug', 'bos');
                  });
            });
        }

        if ($backupQuery->exists()) {
            return (float) $backupQuery->sum('total_budget_line');
        }

        $activeQuery = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        if ($onlyBos) {
            $activeQuery->whereIn('id_sumber_dana', function ($q) {
                $q->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        } elseif ($excludeBos) {
            $activeQuery->where(function ($w) {
                $w->whereNull('id_sumber_dana')
                  ->orWhereNotIn('id_sumber_dana', function ($q) {
                      $q->select('id')->from('sumber_danas')->where('slug', 'bos');
                  });
            });
        }

        return (float) $activeQuery->sum('total_budget_line');
    }

    public static function getPlanningBudget($event, bool $excludeBos = true, bool $strictPlanning = false, bool $onlyBos = false): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $hasBackup = \App\Models\UpdateAnggaranProgramKerja::where('id_tgl_event', $eventId)->exists();
        if (!$hasBackup && $strictPlanning) {
            return 0.0;
        }

        $activeQuery = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        if ($onlyBos) {
            $activeQuery->whereIn('id_sumber_dana', function ($q) {
                $q->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        } elseif ($excludeBos) {
            $activeQuery->where(function ($w) {
                $w->whereNull('id_sumber_dana')
                  ->orWhereNotIn('id_sumber_dana', function ($q) {
                      $q->select('id')->from('sumber_danas')->where('slug', 'bos');
                  });
            });
        }

        return (float) $activeQuery->sum('total_budget_line');
    }

    /**
     * Subquery untuk digunakan dalam addSelect() pada query TanggalPelaksanaanKegiatan (contoh: di Filament Table)
     * untuk mendapatkan aggregate budget_desain secara efisien.
     */
    public static function getDesignBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false)
    {
        if ($onlyBos) {
            $bosCondition = "AND id_sumber_dana IN (SELECT id FROM sumber_danas WHERE slug = 'bos')";
        } else {
            $bosCondition = $excludeBos ? "AND (id_sumber_dana IS NULL OR id_sumber_dana NOT IN (SELECT id FROM sumber_danas WHERE slug = 'bos'))" : "";
        }
        return DB::query()->selectRaw("CASE 
            WHEN EXISTS (SELECT 1 FROM update_anggaran_program_kerja WHERE id_tgl_event = tanggal_pelaksanaan_kegiatan.id {$bosCondition})
            THEN COALESCE((SELECT SUM(total_budget_line) FROM update_anggaran_program_kerja WHERE id_tgl_event = tanggal_pelaksanaan_kegiatan.id {$bosCondition}), 0)
            ELSE COALESCE((SELECT SUM(total_budget_line) FROM anggaran_program_kerja WHERE id_tanggal_pelaksanaan_kegiatan = tanggal_pelaksanaan_kegiatan.id {$bosCondition}), 0)
        END");
    }

    /**
     * Subquery untuk digunakan dalam addSelect() pada query TanggalPelaksanaanKegiatan (contoh: di Filament Table)
     * untuk mendapatkan aggregate budget_perencanaan secara efisien.
     */
    public static function getPlanningBudgetSubquery(bool $excludeBos = true, bool $strictPlanning = false, bool $onlyBos = false)
    {
        if ($onlyBos) {
            $bosCondition = "AND id_sumber_dana IN (SELECT id FROM sumber_danas WHERE slug = 'bos')";
        } else {
            $bosCondition = $excludeBos ? "AND (id_sumber_dana IS NULL OR id_sumber_dana NOT IN (SELECT id FROM sumber_danas WHERE slug = 'bos'))" : "";
        }
        if ($strictPlanning) {
            return DB::query()->selectRaw("CASE 
                WHEN EXISTS (SELECT 1 FROM update_anggaran_program_kerja WHERE id_tgl_event = tanggal_pelaksanaan_kegiatan.id {$bosCondition})
                THEN COALESCE((SELECT SUM(total_budget_line) FROM anggaran_program_kerja WHERE id_tanggal_pelaksanaan_kegiatan = tanggal_pelaksanaan_kegiatan.id {$bosCondition}), 0)
                ELSE 0
            END");
        } else {
            return DB::query()->selectRaw("COALESCE((SELECT SUM(total_budget_line) FROM anggaran_program_kerja WHERE id_tanggal_pelaksanaan_kegiatan = tanggal_pelaksanaan_kegiatan.id {$bosCondition}), 0)");
        }
    }

    /**
     * Menerapkan filter global untuk mengecualikan Investasi dan BOS pada query TanggalPelaksanaanKegiatan.
     */
    public static function applyFilters($query, bool $excludeBos = true, bool $excludeInvestasi = true, bool $onlyBudgeted = false, bool $onlyBos = false, bool $onlyInvestasi = false)
    {
        if ($onlyInvestasi) {
            $query->whereHas('programKerja', function ($q) {
                $q->has('programKerjaInvestasi');
            });
        } elseif ($excludeInvestasi) {
            $query->whereHas('programKerja', function ($q) {
                $q->doesntHave('programKerjaInvestasi');
            });
        }

        if ($onlyBudgeted) {
            $query->whereHas('anggaranProgramKerja', function ($sq) use ($excludeBos, $onlyBos) {
                if ($onlyBos) {
                    $sq->whereIn('id_sumber_dana', function ($ssq) {
                        $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
                } elseif ($excludeBos) {
                    $sq->where(function ($w) {
                        $w->whereNull('id_sumber_dana')
                          ->orWhereNotIn('id_sumber_dana', function ($ssq) {
                              $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                          });
                    });
                }
            });
        } else {
            if ($onlyBos) {
                $query->where(function ($q) {
                    $q->whereHas('anggaranProgramKerja', function ($sq) {
                        $sq->whereIn('id_sumber_dana', function ($ssq) {
                            $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                        });
                    });
                });
            } elseif ($excludeBos) {
                $query->where(function ($q) {
                    $q->whereHas('anggaranProgramKerja', function ($sq) {
                        $sq->where(function ($w) {
                            $w->whereNull('id_sumber_dana')
                              ->orWhereNotIn('id_sumber_dana', function ($ssq) {
                                  $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                              });
                        });
                    })
                        ->orWhereDoesntHave('anggaranProgramKerja');
                });
            }
        }

        return $query;
    }

    /**
     * Subquery untuk mendapatkan aggregate budget honor yang diapprove finance secara efisien.
     */
    public static function getHonorBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false)
    {
        return \App\Models\PengajuanHonor::query()
            ->where('honorable_type', \App\Models\HonorNonEkskur::class)
            ->whereIn('honorable_id', function ($q) use ($excludeBos, $onlyBos) {
                $q->select('id')
                    ->from('rincian_honor')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
                if ($onlyBos) {
                    $q->whereIn('id_anggaran_program_kerja', function ($sq) {
                        $sq->select('id')
                            ->from('anggaran_program_kerja')
                            ->whereIn('id_sumber_dana', function ($ssq) {
                                $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                            });
                    });
                } elseif ($excludeBos) {
                    $q->whereIn('id_anggaran_program_kerja', function ($sq) {
                        $sq->select('id')
                            ->from('anggaran_program_kerja')
                            ->where(function ($w) {
                                $w->whereNull('id_sumber_dana')
                                  ->orWhereNotIn('id_sumber_dana', function ($ssq) {
                                      $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                                  });
                            });
                    });
                }
            })
            ->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE)
            ->selectRaw('COALESCE(SUM(total_amount), 0)');
    }

    /**
     * Menghitung total anggaran fase Pelaksanaan (PenggunaanAnggaran) untuk sebuah TanggalPelaksanaanKegiatan.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @param bool $excludeBos
     * @param bool $onlyBos
     * @return float
     */
    public static function getExecutionBudget($event, bool $excludeBos = true, bool $onlyBos = false): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $query = \App\Models\PenggunaanAnggaran::whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventId) {
            $q->select('id')
                ->from('tanggal_frekuensi_pelaksanaan_projects')
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        });

        if ($onlyBos) {
            $query->whereIn('id_item_anggaran', function ($q) use ($eventId) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                    ->whereIn('id_sumber_dana', function ($sq) {
                        $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
            });
        } elseif ($excludeBos) {
            $query->whereIn('id_item_anggaran', function ($q) use ($eventId) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                    ->where(function ($w) {
                        $w->whereNull('id_sumber_dana')
                          ->orWhereNotIn('id_sumber_dana', function ($sq) {
                              $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                          });
                    });
            });
        }

        return (float) $query->sum('jumlah');
    }

    /**
     * Subquery untuk mendapatkan aggregate budget pelaksanaan (PenggunaanAnggaran) secara efisien.
     */
    public static function getExecutionBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false)
    {
        $query = \App\Models\PenggunaanAnggaran::query()
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
            });

        if ($onlyBos) {
            $query->whereIn('id_item_anggaran', function ($q) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
                    ->whereIn('id_sumber_dana', function ($sq) {
                        $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
            });
        } elseif ($excludeBos) {
            $query->whereIn('id_item_anggaran', function ($q) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
                    ->where(function ($w) {
                        $w->whereNull('id_sumber_dana')
                          ->orWhereNotIn('id_sumber_dana', function ($sq) {
                              $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                          });
                    });
            });
        }

        return $query->selectRaw('COALESCE(SUM(jumlah), 0)');
    }

    /**
     * Subquery untuk mendapatkan aggregate budget persiapan (Pencairan Anggaran) secara rincian item.
     */
    public static function getPersiapanBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false)
    {
        $query = \App\Models\RincianItemPencairanAnggaran::query()
            ->join('pengajuan_pencairan_anggarans', 'rincian_item_pencairan_anggarans.id_pencairan_anggaran', '=', 'pengajuan_pencairan_anggarans.id')
            ->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->where('pengajuan_pencairan_anggarans.id_tanggal_pelaksanaan_kegiatan', DB::raw('tanggal_pelaksanaan_kegiatan.id'));

        if ($onlyBos) {
            $query->whereIn('id_anggaran', function ($sq) {
                $sq->select('id')
                    ->from('anggaran_program_kerja')
                    ->whereIn('id_sumber_dana', function ($ssq) {
                        $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
            });
        } elseif ($excludeBos) {
            $query->whereIn('id_anggaran', function ($sq) {
                $sq->select('id')
                    ->from('anggaran_program_kerja')
                    ->where(function ($w) {
                        $w->whereNull('id_sumber_dana')
                          ->orWhereNotIn('id_sumber_dana', function ($ssq) {
                              $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                          });
                    });
            });
        }

        return $query->selectRaw('COALESCE(SUM(jumlah_pengajuan), 0)');
    }

    /**
     * Menghitung total anggaran fase Pelaporan (RealisasiAnggaran) untuk sebuah TanggalPelaksanaanKegiatan.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @param bool $excludeBos
     * @param bool $onlyBos
     * @return float
     */
    public static function getRealisasiBudget($event, bool $excludeBos = true, bool $onlyBos = false): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $query = \App\Models\RealisasiAnggaran::whereIn('id_tgl_frekuensi', function ($q) use ($eventId) {
            $q->select('id')
                ->from('tanggal_frekuensi_pelaksanaan_projects')
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        });

        if ($onlyBos) {
            $query->whereIn('id_item_anggaran', function ($q) use ($eventId) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                    ->whereIn('id_sumber_dana', function ($sq) {
                        $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
            });
        } elseif ($excludeBos) {
            $query->whereIn('id_item_anggaran', function ($q) use ($eventId) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                    ->where(function ($w) {
                        $w->whereNull('id_sumber_dana')
                          ->orWhereNotIn('id_sumber_dana', function ($sq) {
                              $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                          });
                    });
            });
        }

        return (float) $query->sum('total');
    }

    /**
     * Subquery untuk mendapatkan aggregate budget realisasi (RealisasiAnggaran) secara efisien.
     */
    public static function getRealisasiBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false)
    {
        $query = \App\Models\RealisasiAnggaran::query()
            ->whereIn('id_tgl_frekuensi', function ($q) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
            });

        if ($onlyBos) {
            $query->whereIn('id_item_anggaran', function ($q) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
                    ->whereIn('id_sumber_dana', function ($sq) {
                        $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
            });
        } elseif ($excludeBos) {
            $query->whereIn('id_item_anggaran', function ($q) {
                $q->select('id_item_anggaran')
                    ->from('anggaran_program_kerja')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
                    ->where(function ($w) {
                        $w->whereNull('id_sumber_dana')
                          ->orWhereNotIn('id_sumber_dana', function ($sq) {
                              $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                          });
                    });
            });
        }

        return $query->selectRaw('COALESCE(SUM(total), 0)');
    }



    /**
     * Menerjemahkan filter menjadi opsi boolean untuk BOS dan Investasi.
     */
    public static function determineExclusions(?string $filter): array
    {
        $filter = $filter ?: 'exclude_all';
        return [
            'exclude_bos' => in_array($filter, ['exclude_all', 'exclude_bos', 'only_investasi']),
            'exclude_investasi' => in_array($filter, ['exclude_all', 'exclude_investasi', 'only_bos']),
            'only_bos' => $filter === 'only_bos',
            'only_investasi' => $filter === 'only_investasi',
        ];
    }
}
