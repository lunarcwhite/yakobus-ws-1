<?php

namespace App\Utils\Scorecard;

use App\Models\ProgramKerja;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\PengajuanHonor;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\TahunPelajaran;
use App\Utils\Budget\BudgetStat;
use App\Utils\Cache\CacheStd;
use Carbon\Carbon;

class ScorecardCalculator
{
    public static function getScorecardStats(): array
    {
        $user = auth()->user();
        $userId = $user ? $user->id : 'guest';
        $activeRole = $user ? ($user->currentActiveRole() ?? 'ALL') : 'guest';
        $simOrgId = session('simulated_org_id') ?? 'NONE';
        $tpId = TahunPelajaran::currentId() ?? 'DEF';
        $cacheKey = CacheStd::key('scorecard_stats', 'u', $userId, 'r', $activeRole, 'o', $simOrgId, 'tp', $tpId);

        return CacheStd::remember($cacheKey, function () {
            return [
                'total_project' => self::calculateTotalProject(),
                'approval_keuangan' => self::calculateApprovalKeuangan(),
                'approval_ed' => self::calculateApprovalED(),
                'approval_ku' => self::calculateApprovalKU(),
                'budget_pelaksanaan_pct' => self::calculateBudgetPelaksanaanPct(),
                'perencanaan_selesai_pct' => self::calculatePerencanaanSelesaiPct(),
                'budget_pelaporan_pct' => self::calculateBudgetPelaporanPct(),
                'lpj_compliance_pct' => self::calculateLpjCompliancePct(),
                'capaian_outcome_pct' => self::calculateCapaianOutcomePct(),
            ];
        }, 30);
    }

    protected static function calculateTotalProject(): array
    {
        $queryApproved = ProgramKerja::where('status_approval', StatusApproval::DIAPPROVE_PLH);
        \App\Utils\Database\QueryUtils::applyAccessControl($queryApproved);

        $queryTotal = ProgramKerja::query();
        \App\Utils\Database\QueryUtils::applyAccessControl($queryTotal);

        return [
            'approved' => $queryApproved->count(),
            'total' => $queryTotal->count(),
        ];
    }

    protected static function calculateApprovalKeuangan(): array
    {
        // Approval keuangan usually only seen by KEUANGAN role, 
        // which bypasses ACL anyway.
        $queryPencairan = PengajuanPencairanAnggaran::where(
            'status_approval',
            StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE
        );
        $countPencairan = $queryPencairan->count();
        $trendPencairan = self::getTrendData($queryPencairan);

        $pendingHonorStatuses = [
            StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
            ...StatusApprovalProposal::pendingFinance(),
        ];

        $queryHonor = PengajuanHonor::whereIn(
            'status_approval',
            $pendingHonorStatuses
        );
        $countHonor = $queryHonor->count();
        $trendHonor = self::getTrendData($queryHonor);

        // Merge trends by summing
        $trendTotal = [];
        for ($i = 0; $i < 7; $i++) {
            $trendTotal[] = ($trendPencairan[$i] ?? 0) + ($trendHonor[$i] ?? 0);
        }

        return [
            'count' => $countPencairan + $countHonor,
            'trend' => $trendTotal
        ];
    }

    protected static function calculateApprovalED(): array
    {
        $query = ProgramKerja::where('status_approval', StatusApproval::DIAJUKAN_KE_PLH);
        \App\Utils\Database\QueryUtils::applyAccessControl($query);
        return [
            'count' => $query->count(),
            'trend' => self::getTrendData($query)
        ];
    }

    protected static function calculateApprovalKU(): array
    {
        $query = ProgramKerja::where('status_approval', StatusApproval::DIAJUKAN);
        \App\Utils\Database\QueryUtils::applyAccessControl($query);
        return [
            'count' => $query->count(),
            'trend' => self::getTrendData($query)
        ];
    }

    protected static function calculateBudgetPelaksanaanPct(): float
    {
        $phases = BudgetStat::getBudgetPhasesPerCategory([
            'exclude_bos' => true,
            'exclude_investasi' => true,
            'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
            'tahun_pelajaran' => TahunPelajaran::currentId(),
        ]);

        $totalPerencanaan = (float) $phases->sum('perencanaan');
        $totalPersiapan = (float) $phases->sum('persiapan');

        return $totalPerencanaan > 0
            ? round(($totalPersiapan / $totalPerencanaan) * 100, 1)
            : 0.0;
    }

    protected static function calculatePerencanaanSelesaiPct(): float
    {
        $currentMonth = now()->month;

        $baseQuery = TanggalFrekuensiPelaksanaanProject::query()
            ->where(function ($q) use ($currentMonth) {
                $q->whereMonth('tanggal_mulai', $currentMonth)
                    ->orWhereMonth('tanggal_selesai', $currentMonth);
            })
            ->where(function ($q) {
                $q->whereHas('tanggalPelaksanaanKegiatan', function ($sq) {
                    $sq->whereIn('frekuensi', [
                        \App\Enums\StatusFrekuensi::Bulanan,
                        \App\Enums\StatusFrekuensi::Bulan2,
                        \App\Enums\StatusFrekuensi::Kuartal,
                    ]);
                })
                ->orWhere(function ($sq) {
                    $sq->where(function ($ssq) {
                        $ssq->whereHas('tanggalPelaksanaanKegiatan', function ($sssq) {
                            $sssq->whereNotIn('frekuensi', [
                                \App\Enums\StatusFrekuensi::Bulanan,
                                \App\Enums\StatusFrekuensi::Bulan2,
                                \App\Enums\StatusFrekuensi::Kuartal,
                            ])->orWhereNull('frekuensi');
                        });
                    })
                    ->whereRaw('id = (
                        SELECT t2.id 
                        FROM tanggal_frekuensi_pelaksanaan_projects t2 
                        WHERE t2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
                        ORDER BY t2.tanggal_mulai ASC, t2.id ASC
                        LIMIT 1
                    )');
                });
            });

        \App\Utils\Database\QueryUtils::applyAccessControl($baseQuery, 'tanggalPelaksanaanKegiatan.programKerja');

        $totalEventBulanIni = (clone $baseQuery)->count();

        $selesaiPerencanaan = (clone $baseQuery)
            ->where('status_perencanaan', StatusPerencanaan::APPROVED)
            ->count();

        return $totalEventBulanIni > 0
            ? round(($selesaiPerencanaan / $totalEventBulanIni) * 100, 1)
            : 0.0;
    }

    protected static function calculateBudgetPelaporanPct(): float
    {
        $phases = BudgetStat::getBudgetPhasesPerCategory([
            'exclude_bos' => true,
            'exclude_investasi' => true,
            'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
            'tahun_pelajaran' => TahunPelajaran::currentId(),
        ]);

        $totalPerencanaan = (float) $phases->sum('perencanaan');
        $totalPelaporan = (float) $phases->sum('pelaporan');

        return $totalPerencanaan > 0
            ? round(($totalPelaporan / $totalPerencanaan) * 100, 1)
            : 0.0;
    }

    protected static function calculateLpjCompliancePct(): float
    {
        $phases = BudgetStat::getBudgetPhasesPerCategory([
            'exclude_bos' => true,
            'exclude_investasi' => true,
            'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
            'tahun_pelajaran' => TahunPelajaran::currentId(),
        ]);

        $totalPersiapan = (float) $phases->sum('persiapan');
        $totalPelaporan = (float) $phases->sum('pelaporan');

        return $totalPersiapan > 0
            ? round(($totalPelaporan / $totalPersiapan) * 100, 1)
            : 0.0;
    }

    protected static function calculateCapaianOutcomePct(): float
    {
        $query = ProgramKerja::with('indikatorOutcome');
        \App\Utils\Database\QueryUtils::applyAccessControl($query);
        $pkQuery = $query->get();

        $outcomePersentase = $pkQuery
            ->map(fn($pk) => $pk->capaian_outcome_pct)
            ->filter(fn($v) => !is_null($v))
            ->values();

        return $outcomePersentase->isNotEmpty()
            ? round($outcomePersentase->avg(), 1)
            : 0.0;
    }

    protected static function getTrendData(\Illuminate\Database\Eloquent\Builder $query): array
    {
        $data = clone $query;
        $data = $data
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $trend[] = $data[$date] ?? 0;
        }

        return $trend;
    }
}
