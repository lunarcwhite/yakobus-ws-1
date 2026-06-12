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
    public static function getDesignBudget($event, bool $excludeBos = true): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $backupQuery = \App\Models\UpdateAnggaranProgramKerja::where('id_tgl_event', $eventId);
        if ($excludeBos) {
            $backupQuery->whereNotIn('id_sumber_dana', function ($q) {
                $q->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        }

        if ($backupQuery->exists()) {
            return (float) $backupQuery->sum('total_budget_line');
        }

        $activeQuery = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        if ($excludeBos) {
            $activeQuery->whereNotIn('id_sumber_dana', function ($q) {
                $q->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        }

        return (float) $activeQuery->sum('total_budget_line');
    }

    public static function getPlanningBudget($event, bool $excludeBos = true, bool $strictPlanning = false): float
    {
        $eventId = $event instanceof TanggalPelaksanaanKegiatan ? $event->id : $event;

        $hasBackup = \App\Models\UpdateAnggaranProgramKerja::where('id_tgl_event', $eventId)->exists();
        if (!$hasBackup && $strictPlanning) {
            return 0.0;
        }

        $activeQuery = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $eventId);
        if ($excludeBos) {
            $activeQuery->whereNotIn('id_sumber_dana', function ($q) {
                $q->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        }

        return (float) $activeQuery->sum('total_budget_line');
    }

    /**
     * Subquery untuk digunakan dalam addSelect() pada query TanggalPelaksanaanKegiatan (contoh: di Filament Table)
     * untuk mendapatkan aggregate budget_desain secara efisien.
     */
    public static function getDesignBudgetSubquery(bool $excludeBos = true)
    {
        $bosCondition = $excludeBos ? "AND id_sumber_dana NOT IN (SELECT id FROM sumber_danas WHERE slug = 'bos')" : "";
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
    public static function getPlanningBudgetSubquery(bool $excludeBos = true, bool $strictPlanning = false)
    {
        $bosCondition = $excludeBos ? "AND id_sumber_dana NOT IN (SELECT id FROM sumber_danas WHERE slug = 'bos')" : "";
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
    public static function applyFilters($query, bool $excludeBos = true, bool $excludeInvestasi = true, bool $onlyBudgeted = false)
    {
        if ($excludeInvestasi) {
            $query->whereHas('programKerja', function ($q) {
                $q->doesntHave('programKerjaInvestasi');
            });
        }

        if ($onlyBudgeted) {
            $query->whereHas('anggaranProgramKerja', function ($sq) use ($excludeBos) {
                if ($excludeBos) {
                    $sq->whereNotIn('id_sumber_dana', function ($ssq) {
                        $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
                }
            });
        } else {
            if ($excludeBos) {
                $query->where(function ($q) {
                    $q->whereHas('anggaranProgramKerja', function ($sq) {
                        $sq->whereNotIn('id_sumber_dana', function ($ssq) {
                            $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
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
    public static function getHonorBudgetSubquery(bool $excludeBos = true)
    {
        return \App\Models\PengajuanHonor::query()
            ->where('honorable_type', \App\Models\HonorNonEkskur::class)
            ->whereIn('honorable_id', function ($q) use ($excludeBos) {
                $q->select('id')
                    ->from('rincian_honor')
                    ->whereColumn('id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id');
                if ($excludeBos) {
                    $q->whereIn('id_anggaran_program_kerja', function ($sq) {
                        $sq->select('id')
                            ->from('anggaran_program_kerja')
                            ->whereNotIn('id_sumber_dana', function ($ssq) {
                                $ssq->select('id')->from('sumber_danas')->where('slug', 'bos');
                            });
                    });
                }
            })
            ->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE)
            ->selectRaw('COALESCE(SUM(total_amount), 0)');
    }

    /**
     * Menerjemahkan filter menjadi opsi boolean untuk BOS dan Investasi.
     */
    public static function determineExclusions(?string $filter): array
    {
        $filter = $filter ?: 'exclude_all';
        return [
            'exclude_bos' => in_array($filter, ['exclude_all', 'exclude_bos']),
            'exclude_investasi' => in_array($filter, ['exclude_all', 'exclude_investasi']),
        ];
    }
}
