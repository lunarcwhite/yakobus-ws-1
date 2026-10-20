<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BudgetPhaseCalculator
{
    /**
     * Resolves active organization ID considering simulation mode and cross-unit roles.
     */
    public static function resolveOrganizationId(mixed $orgId = null): ?int
    {
        if (blank($orgId) || $orgId === 'all') {
            $simOrgId = session('simulated_org_id');
            if ($simOrgId) {
                return (int) $simOrgId;
            }
            $user = auth()->user();
            if ($user && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
                return $user->organizationId();
            }
            return null;
        }

        return is_numeric($orgId) ? (int) $orgId : null;
    }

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

        $backupQuery = \App\Models\UpdateAnggaranProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tgl_event', $eventId);
        self::applyBosFilter($backupQuery, 'update_anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);

        if ($backupQuery->exists()) {
            return (float) $backupQuery->sum('total_budget_line');
        }

        $activeQuery = AnggaranProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where('id_tanggal_pelaksanaan_kegiatan', $eventId)
            ->where(function ($q) {
                $q->whereNull('input_phase')
                    ->orWhere('input_phase', '!=', 'Planning');
            });

        self::applyBosFilter($activeQuery, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);

        return (float) $activeQuery->sum('total_budget_line');
    }

    public static function getPlanningBudget($event, bool $excludeBos = true, bool $strictPlanning = false, bool $onlyBos = false): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $onlyNewPlanningLines = false;
        if ($strictPlanning) {
            $backupQuery = \App\Models\UpdateAnggaranProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('id_tgl_event', $eventId);
            self::applyBosFilter($backupQuery, 'update_anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
            if (!$backupQuery->exists()) {
                // An event with no Design budget has no snapshot to copy. Only
                // explicit Planning additions on an approved project qualify.
                $onlyNewPlanningLines = true;
            }
        }

        $activeQuery = AnggaranProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        if ($onlyNewPlanningLines) {
            $activeQuery->where('input_phase', 'Planning')
                ->whereHas('programKerja', fn ($query) => $query
                    ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->where('status_approval', \App\Enums\StatusApproval::DIAPPROVE_PLH));
        }
        self::applyBosFilter($activeQuery, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);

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
        $phaseCondition = Schema::hasColumn('anggaran_program_kerja', 'input_phase')
            ? "AND (input_phase IS NULL OR input_phase != 'Planning')"
            : "";
        return DB::query()->selectRaw("CASE 
            WHEN EXISTS (SELECT 1 FROM update_anggaran_program_kerja WHERE id_tgl_event = tanggal_pelaksanaan_kegiatan.id {$bosCondition})
            THEN COALESCE((SELECT SUM(total_budget_line) FROM update_anggaran_program_kerja WHERE id_tgl_event = tanggal_pelaksanaan_kegiatan.id {$bosCondition}), 0)
            ELSE COALESCE((SELECT SUM(total_budget_line) FROM anggaran_program_kerja WHERE id_tanggal_pelaksanaan_kegiatan = tanggal_pelaksanaan_kegiatan.id {$phaseCondition} {$bosCondition}), 0)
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
            $approvedProject = \App\Enums\StatusApproval::DIAPPROVE_PLH->value;
            return DB::query()->selectRaw("CASE 
                WHEN EXISTS (SELECT 1 FROM update_anggaran_program_kerja WHERE id_tgl_event = tanggal_pelaksanaan_kegiatan.id {$bosCondition})
                THEN COALESCE((SELECT SUM(total_budget_line) FROM anggaran_program_kerja WHERE id_tanggal_pelaksanaan_kegiatan = tanggal_pelaksanaan_kegiatan.id {$bosCondition}), 0)
                ELSE COALESCE((SELECT SUM(total_budget_line) FROM anggaran_program_kerja
                    WHERE id_tanggal_pelaksanaan_kegiatan = tanggal_pelaksanaan_kegiatan.id
                    AND input_phase = 'Planning' {$bosCondition}
                    AND EXISTS (SELECT 1 FROM program_kerja
                        WHERE program_kerja.id = tanggal_pelaksanaan_kegiatan.id_program_kerja
                        AND program_kerja.status_approval = {$approvedProject})), 0)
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
        self::applyInvestasiFilter($query, $excludeInvestasi, $onlyInvestasi);

        if ($onlyBudgeted) {
            $query->where(function ($q) use ($excludeBos, $onlyBos) {
                $q->whereHas('anggaranProgramKerja', function ($sq) use ($excludeBos, $onlyBos) {
                    self::applyBosFilter($sq, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
                })->orWhereHas('updateAnggaranProgramKerja', function ($sq) use ($excludeBos, $onlyBos) {
                    if (Schema::hasColumn('update_anggaran_program_kerja', 'id_sumber_dana')) {
                        self::applyBosFilter($sq, 'update_anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
                    }
                });
            });
        } else {
            if ($onlyBos) {
                $query->whereHas('anggaranProgramKerja', function ($sq) use ($excludeBos, $onlyBos) {
                    self::applyBosFilter($sq, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
                });
            } elseif ($excludeBos) {
                $query->where(function ($q) use ($excludeBos, $onlyBos) {
                    $q->whereHas('anggaranProgramKerja', function ($sq) use ($excludeBos, $onlyBos) {
                        self::applyBosFilter($sq, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
                    })->orWhereDoesntHave('anggaranProgramKerja');
                });
            }
        }

        return $query;
    }

    /**
     * Subquery untuk mendapatkan aggregate budget honor secara efisien.
     */
    public static function getHonorBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false, bool $approvedOnly = true)
    {
        $query = \App\Models\PengajuanHonor::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where('honorable_type', \App\Models\HonorNonEkskur::class)
            ->whereIn('honorable_id', function ($q) use ($excludeBos, $onlyBos) {
                $q->select('id')
                    ->from('rincian_honor')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');

                $q->whereIn('id_anggaran_program_kerja', function ($sq) use ($excludeBos, $onlyBos) {
                    $sq->select('id')->from('anggaran_program_kerja');
                    self::applyBosFilter($sq, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
                });
            });

        if ($approvedOnly) {
            $query->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
        } else {
            $query->where('status_approval', '!=', \App\Enums\StatusApprovalProposal::DIREJECT_FINANCE);
        }

        return $query->selectRaw('COALESCE(SUM(total_amount), 0)');
    }

    // ponytail: fase Pelaksanaan (Execution) sudah tidak ditampilkan di Dashboard Anggaran karena alur penggunaan anggaran digantikan Realisasi di LPJ. Method tetap dipertahankan untuk backward compatibility query internal (BudgetStat, dll). Hapus saat model PenggunaanAnggaran benar-benar dipensiunkan.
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

        $query = \App\Models\PenggunaanAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventId) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
            });

        $query->whereIn('id_item_anggaran', function ($q) use ($eventId, $excludeBos, $onlyBos) {
            $q->select('id_item_anggaran')
                ->from('anggaran_program_kerja')
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
            self::applyBosFilter($q, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
        });

        return (float) $query->sum('jumlah');
    }

    // ponytail: fase Pelaksanaan (Execution) sudah tidak ditampilkan di Dashboard Anggaran. Subquery tetap dipertahankan untuk BudgetStat::getBudgetPhases() aggregate internal. Hapus saat model PenggunaanAnggaran benar-benar dipensiunkan.
    /**
     * Subquery untuk mendapatkan aggregate budget pelaksanaan (PenggunaanAnggaran) secara efisien.
     */
    public static function getExecutionBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false)
    {
        $query = \App\Models\PenggunaanAnggaran::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
            });

        $query->whereIn('id_item_anggaran', function ($q) use ($excludeBos, $onlyBos) {
            $q->select('id_item_anggaran')
                ->from('anggaran_program_kerja')
                ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
            self::applyBosFilter($q, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
        });

        return $query->selectRaw('COALESCE(SUM(jumlah), 0)');
    }

    /**
     * Subquery untuk mendapatkan aggregate budget persiapan (Pencairan Anggaran) secara rincian item.
     * Untuk pencairan jenis Cash, hanya menghitung jumlah yang sudah diambil (PengajuanAnggaranDiambil).
     */
    public static function getPersiapanBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false, bool $approvedOnly = true)
    {
        $query = \App\Models\RincianItemPencairanAnggaran::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->join('pengajuan_pencairan_anggarans', 'rincian_item_pencairan_anggarans.id_pencairan_anggaran', '=', 'pengajuan_pencairan_anggarans.id');

        if ($approvedOnly) {
            $query->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
        }

        $query->where(function ($w) {
            $w->whereColumn('pengajuan_pencairan_anggarans.id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
                ->orWhereIn('pengajuan_pencairan_anggarans.id_tgl_frekuensi', function ($sq) {
                    $sq->select('id')
                        ->from('tanggal_frekuensi_pelaksanaan_projects')
                        ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
                });
        });

        $query->whereIn('id_anggaran', function ($sq) use ($excludeBos, $onlyBos) {
            $sq->select('id')->from('anggaran_program_kerja');
            self::applyBosFilter($sq, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
        });

        return $query->selectRaw("COALESCE(SUM(
            CASE 
                WHEN pengajuan_pencairan_anggarans.jenis_pencairan_anggaran = 'Cash' 
                THEN rincian_item_pencairan_anggarans.jumlah_pengajuan * (
                    COALESCE((SELECT SUM(jumlah_anggaran_yang_diambil) FROM pengajuan_anggaran_diambil WHERE id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id), 0) 
                    / NULLIF(pengajuan_pencairan_anggarans.total_pencairan, 0)
                )
                ELSE rincian_item_pencairan_anggarans.jumlah_pengajuan 
            END
        ), 0)");
    }

    /**
     * Menghitung total anggaran fase Persiapan (Pencairan Anggaran) untuk sebuah TanggalPelaksanaanKegiatan.
     * Untuk pencairan jenis Cash, hanya menghitung proporsi yang sudah diambil (PengajuanAnggaranDiambil).
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @param bool $excludeBos
     * @param bool $onlyBos
     * @param bool $approvedOnly
     * @return float
     */
    public static function getPersiapanBudget($event, bool $excludeBos = false, bool $onlyBos = false, bool $approvedOnly = true): float
    {
        if (!Schema::hasTable('rincian_item_pencairan_anggarans') || !Schema::hasTable('pengajuan_pencairan_anggarans')) {
            return 0.0;
        }

        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $frekuensiIds = \App\Models\TanggalFrekuensiPelaksanaanProject::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tanggal_pelaksanaan_kegiatan', $eventId)->pluck('id')->toArray();

        $query = \App\Models\RincianItemPencairanAnggaran::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->join('pengajuan_pencairan_anggarans', 'rincian_item_pencairan_anggarans.id_pencairan_anggaran', '=', 'pengajuan_pencairan_anggarans.id');

        if ($approvedOnly) {
            $query->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
        }

        $query->where(function ($w) use ($eventId, $frekuensiIds) {
            $w->where('pengajuan_pencairan_anggarans.id_tanggal_pelaksanaan_kegiatan', $eventId);
            if (!empty($frekuensiIds)) {
                $w->orWhereIn('pengajuan_pencairan_anggarans.id_tgl_frekuensi', $frekuensiIds);
            }
        });

        if ($excludeBos || $onlyBos) {
            $query->whereIn('id_anggaran', function ($sq) use ($excludeBos, $onlyBos) {
                $sq->select('id')->from('anggaran_program_kerja');
                self::applyBosFilter($sq, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
            });
        }

        return (float) $query->sum(DB::raw("
            CASE 
                WHEN pengajuan_pencairan_anggarans.jenis_pencairan_anggaran = 'Cash' 
                THEN rincian_item_pencairan_anggarans.jumlah_pengajuan * (
                    COALESCE((SELECT SUM(jumlah_anggaran_yang_diambil) FROM pengajuan_anggaran_diambil WHERE id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id), 0) 
                    / NULLIF(pengajuan_pencairan_anggarans.total_pencairan, 0)
                )
                ELSE rincian_item_pencairan_anggarans.jumlah_pengajuan 
            END
        "));
    }

    /**
     * Menghitung total pengajuan honor disetujui Finance untuk sebuah TanggalPelaksanaanKegiatan.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @param bool $excludeBos
     * @param bool $onlyBos
     * @param bool $approvedOnly
     * @return float
     */
    public static function getHonorBudget($event, bool $excludeBos = false, bool $onlyBos = false, bool $approvedOnly = true): float
    {
        if (!Schema::hasTable('pengajuan_honors') || !Schema::hasTable('rincian_honor')) {
            return 0.0;
        }

        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $query = \App\Models\PengajuanHonor::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where('honorable_type', \App\Models\HonorNonEkskur::class)
            ->whereIn('honorable_id', function ($q) use ($eventId, $excludeBos, $onlyBos) {
                $q->select('id')->from('rincian_honor')->where('id_tanggal_pelaksanaan_kegiatan', $eventId);

                if ($excludeBos || $onlyBos) {
                    $q->whereIn('id_anggaran_program_kerja', function ($sq) use ($excludeBos, $onlyBos) {
                        $sq->select('id')->from('anggaran_program_kerja');
                        self::applyBosFilter($sq, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
                    });
                }
            });

        if ($approvedOnly) {
            $query->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
        } else {
            $query->where('status_approval', '!=', \App\Enums\StatusApprovalProposal::DIREJECT_FINANCE);
        }

        return (float) $query->sum('total_amount');
    }

    /**
     * Menghitung total anggaran fase Pelaporan (RealisasiAnggaran) untuk sebuah TanggalPelaksanaanKegiatan.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @param bool $excludeBos
     * @param bool $onlyBos
     * @param bool $approvedOnly
     * @return float
     */
    public static function getRealisasiBudget($event, bool $excludeBos = true, bool $onlyBos = false, bool $approvedOnly = true): float
    {
        if (!Schema::hasTable('realisasi_anggarans') || !Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            return 0.0;
        }

        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $query = \App\Models\RealisasiAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tgl_frekuensi', function ($q) use ($eventId, $approvedOnly) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);

                if ($approvedOnly) {
                    $q->whereIn('id', function ($sub) {
                        $sub->select('id_tgl_frekuensi')
                            ->from('approval_lpj')
                            ->whereIn('status_approved', [
                                \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE,
                                \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                                \App\Enums\StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                            ]);
                    });
                }
            });

        $query->whereIn('id_item_anggaran', function ($q) use ($eventId, $excludeBos, $onlyBos) {
            $q->select('id_item_anggaran')
                ->from('anggaran_program_kerja')
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
            self::applyBosFilter($q, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
        });

        return (float) $query->sum('total');
    }

    /**
     * Subquery untuk mendapatkan aggregate budget realisasi (RealisasiAnggaran) secara efisien.
     */
    public static function getRealisasiBudgetSubquery(bool $excludeBos = true, bool $onlyBos = false, bool $approvedOnly = true)
    {
        $query = \App\Models\RealisasiAnggaran::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tgl_frekuensi', function ($q) use ($approvedOnly) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');

                if ($approvedOnly) {
                    $q->whereIn('id', function ($sub) {
                        $sub->select('id_tgl_frekuensi')
                            ->from('approval_lpj')
                            ->whereIn('status_approved', [
                                \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE,
                                \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                                \App\Enums\StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                            ]);
                    });
                }
            });

        $query->whereIn('id_item_anggaran', function ($q) use ($excludeBos, $onlyBos) {
            $q->select('id_item_anggaran')
                ->from('anggaran_program_kerja')
                ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
            self::applyBosFilter($q, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
        });

        return $query->selectRaw('COALESCE(SUM(total), 0)');
    }

    /**
     * Menghitung total pengembalian (CashIn) untuk sebuah TanggalPelaksanaanKegiatan.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @return float
     */
    public static function getCashInBudget($event): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        return (float) \App\Models\CashIn::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventId) {
            $q->select('id')
                ->from('tanggal_frekuensi_pelaksanaan_projects')
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        })->sum('jumlah_yang_dikembalikan');
    }

    /**
     * Subquery untuk mendapatkan aggregate pengembalian budget (CashIn) secara efisien per event.
     */
    public static function getCashInBudgetSubquery()
    {
        return \App\Models\CashIn::query()
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
            })
            ->selectRaw('COALESCE(SUM(jumlah_yang_dikembalikan), 0)');
    }

    /**
     * Menghitung total CashIn beserta pecahan Cash & Transfer untuk daftar event ID.
     */
    public static function getTotalCashInForEvents(array $eventIds): array
    {
        if (empty($eventIds) || !\Illuminate\Support\Facades\Schema::hasTable('cash_ins')) {
            return [
                'total' => 0.0,
                'cash' => 0.0,
                'transfer' => 0.0,
            ];
        }

        $cashInQuery = \App\Models\CashIn::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventIds) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
            });

        $total = (float) $cashInQuery->sum('jumlah_yang_dikembalikan');
        $cash = (float) (clone $cashInQuery)->where('jenis_pengembalian', \App\Enums\JenisPengembalian::CASH)->sum('jumlah_yang_dikembalikan');
        $transfer = (float) (clone $cashInQuery)->where('jenis_pengembalian', \App\Enums\JenisPengembalian::TRANSFER)->sum('jumlah_yang_dikembalikan');

        return [
            'total' => $total,
            'cash' => $cash,
            'transfer' => $transfer,
        ];
    }

    /**
     * Menghitung total penggantian defisit LPJ untuk sebuah TanggalPelaksanaanKegiatan.
     *
     * @param TanggalPelaksanaanKegiatan|int $event
     * @return float
     */
    public static function getDefisitBudget($event): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        return (float) \App\Models\Defisit::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventId) {
            $q->select('id')
                ->from('tanggal_frekuensi_pelaksanaan_projects')
                ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        })->sum('jumlah_defisit');
    }

    /**
     * Subquery untuk mendapatkan aggregate defisit LPJ secara efisien per event.
     */
    public static function getDefisitBudgetSubquery()
    {
        return \App\Models\Defisit::query()
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
            })
            ->selectRaw('COALESCE(SUM(jumlah_defisit), 0)');
    }

    /**
     * Menghitung total Defisit beserta pecahan Cash & Transfer untuk daftar event ID.
     */
    public static function getTotalDefisitForEvents(array $eventIds): array
    {
        if (empty($eventIds) || !\Illuminate\Support\Facades\Schema::hasTable('defisits')) {
            return [
                'total' => 0.0,
                'cash' => 0.0,
                'transfer' => 0.0,
            ];
        }

        $defisitQuery = \App\Models\Defisit::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', function ($q) use ($eventIds) {
                $q->select('id')
                    ->from('tanggal_frekuensi_pelaksanaan_projects')
                    ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds);
            });

        $total = (float) $defisitQuery->sum('jumlah_defisit');
        $cash = (float) (clone $defisitQuery)->where('jenis_pembayaran', \App\Enums\JenisPengembalian::CASH)->sum('jumlah_defisit');
        $transfer = (float) (clone $defisitQuery)->where('jenis_pembayaran', \App\Enums\JenisPengembalian::TRANSFER)->sum('jumlah_defisit');

        return [
            'total' => $total,
            'cash' => $cash,
            'transfer' => $transfer,
        ];
    }

    /**
     * Menghitung total anggaran persiapan bersih (Dana Cair Gross - Cash In + Defisit).
     */
    public static function getNetPersiapanBudgetTotal($event, bool $excludeBos = false, bool $onlyBos = false, bool $approvedOnly = true): float
    {
        $grossPersiapan = self::getPersiapanBudgetTotal($event, $excludeBos, $onlyBos, $approvedOnly);
        $cashIn = self::getCashInBudget($event);
        $defisit = self::getDefisitBudget($event);

        return max(0.0, $grossPersiapan - $cashIn + $defisit);
    }

    /**
     * Apply BOS filter ke query yang punya kolom id_sumber_dana.
     * Menstandarisasi pola whereNull + whereNotIn di seluruh codebase.
     */
    public static function applyBosFilter($query, string $column, bool $excludeBos, bool $onlyBos)
    {
        if ($onlyBos) {
            return $query->whereIn($column, function ($q) {
                $q->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        }
        if ($excludeBos) {
            return $query->where(function ($w) use ($column) {
                $w->whereNull($column)
                    ->orWhereNotIn($column, function ($q) {
                        $q->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
            });
        }
        return $query;
    }

    /**
     * Apply Investasi filter ke query yang punya relasi programKerja.
     */
    public static function applyInvestasiFilter($query, bool $excludeInvestasi, bool $onlyInvestasi, ?string $relationPath = 'programKerja')
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('program_kerja_investasis')) {
            return $query;
        }

        if ($onlyInvestasi) {
            return $relationPath ? $query->whereHas($relationPath, fn($q) => $q->has('programKerjaInvestasi')) : $query->has('programKerjaInvestasi');
        }
        if ($excludeInvestasi) {
            return $relationPath ? $query->whereHas($relationPath, fn($q) => $q->doesntHave('programKerjaInvestasi')) : $query->doesntHave('programKerjaInvestasi');
        }
        return $query;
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

    /**
     * Menghitung total honor ekskur disetujui Finance untuk sebuah Program Kerja.
     */
    public static function getHonorEkskurBudget(\App\Models\ProgramKerja|int $proker, bool $approvedOnly = true): float
    {
        $honorTable = (new \App\Models\HonorEkskur)->getTable();
        if (!Schema::hasTable('pengajuan_honors') || !Schema::hasTable($honorTable)) {
            return 0.0;
        }

        $prokerId = $proker instanceof \App\Models\ProgramKerja ? $proker->id : $proker;
        if (!$prokerId) {
            return 0.0;
        }

        $query = \App\Models\PengajuanHonor::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where('honorable_type', \App\Models\HonorEkskur::class)
            ->whereHasMorph('honorable', [\App\Models\HonorEkskur::class], function ($q) use ($prokerId) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                  ->where('id_program_kerja', $prokerId);
            });

        if ($approvedOnly) {
            $query->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
        }

        return (float) $query->sum('total_amount');
    }

    /**
     * Menghitung total anggaran fase Persiapan (Pencairan + Honor) untuk sebuah TanggalPelaksanaanKegiatan.
     */
    public static function getPersiapanBudgetTotal($event, bool $excludeBos = false, bool $onlyBos = false, bool $approvedOnly = true, ?bool $approvedHonorOnly = null): float
    {
        return self::getPersiapanBudget($event, $excludeBos, $onlyBos, $approvedOnly)
            + self::getHonorBudget($event, $excludeBos, $onlyBos, $approvedHonorOnly ?? $approvedOnly);
    }

    /**
     * Menghitung total anggaran fase Pelaporan (Realisasi + Honor) untuk sebuah TanggalPelaksanaanKegiatan.
     */
    public static function getRealisasiBudgetTotal($event, bool $excludeBos = true, bool $onlyBos = false, bool $approvedOnly = true): float
    {
        return self::getRealisasiBudget($event, $excludeBos, $onlyBos, $approvedOnly)
            + self::getHonorBudget($event, $excludeBos, $onlyBos, $approvedOnly);
    }
}
