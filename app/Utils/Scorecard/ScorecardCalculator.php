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
use App\Utils\Budget\BudgetStat;
use App\Utils\Cache\CacheStd;
use Carbon\Carbon;

class ScorecardCalculator
{
    public static function getScorecardStats(): array
    {
        $user = auth()->user();
        $userId = $user ? $user->id : 'guest';
        $cacheKey = CacheStd::key('scorecard_stats', 'user', $userId);
        
        return CacheStd::remember($cacheKey, function () {
            return [
                'total_project' => self::calculateTotalProject(),
                'approval_keuangan' => self::calculateApprovalKeuangan(),
                'approval_ed' => self::calculateApprovalED(),
                'approval_ku' => self::calculateApprovalKU(),
                'budget_pelaksanaan_pct' => self::calculateBudgetPelaksanaanPct(),
                'perencanaan_selesai_pct' => self::calculatePerencanaanSelesaiPct(),
                'budget_pelaporan_pct' => self::calculateBudgetPelaporanPct(),
                'capaian_outcome_pct' => self::calculateCapaianOutcomePct(),
            ];
        });
    }

    protected static function calculateTotalProject(): int
    {
        $query = ProgramKerja::query();
        \App\Utils\Database\QueryUtils::applyAccessControl($query);
        return $query->count();
    }

    protected static function calculateApprovalKeuangan(): array
    {
        // Approval keuangan usually only seen by KEUANGAN role, 
        // which bypasses ACL anyway.
        $queryPencairan = PengajuanPencairanAnggaran::where(
            'status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE
        );
        $countPencairan = $queryPencairan->count();
        $trendPencairan = self::getTrendData($queryPencairan);

        $queryHonor = PengajuanHonor::whereIn(
            'status_approval', StatusApprovalProposal::pendingFinance()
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
        ]);

        $totalPerencanaan = (float) $phases->sum('perencanaan');
        $totalPelaksanaan = (float) $phases->sum('pelaksanaan');

        return $totalPerencanaan > 0
            ? round(($totalPelaksanaan / $totalPerencanaan) * 100, 1)
            : 0.0;
    }

    protected static function calculatePerencanaanSelesaiPct(): float
    {
        $currentMonth = now()->month;

        $baseQuery = TanggalFrekuensiPelaksanaanProject::query()
            ->where(function ($q) use ($currentMonth) {
                $q->whereMonth('tanggal_mulai', $currentMonth)
                  ->orWhereMonth('tanggal_selesai', $currentMonth);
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
        $currentMonth = now()->month;

        $phases = BudgetStat::getBudgetPhasesPerMonth([
            'exclude_bos' => true,
            'exclude_investasi' => true,
        ]);

        $bulanIni = $phases->first(fn($item) => $item['month_num'] === $currentMonth);

        $perencanaan = (float) ($bulanIni['perencanaan'] ?? 0);
        $pelaporan = (float) ($bulanIni['pelaporan'] ?? 0);

        return $perencanaan > 0
            ? round(($pelaporan / $perencanaan) * 100, 1)
            : 0.0;
    }

    protected static function calculateCapaianOutcomePct(): float
    {
        $query = ProgramKerja::with('indikatorOutcome');
        \App\Utils\Database\QueryUtils::applyAccessControl($query);
        $pkQuery = $query->get();

        $outcomePersentase = $pkQuery
            ->map(function ($pk) {
                $indikators = $pk->indikatorOutcome;
                $total = $indikators->count();
                if ($total === 0) return null;
                $filled = $indikators->filter(fn($i) => !is_null($i->aktual) && $i->aktual !== '')->count();
                return ($filled / $total) * 100;
            })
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
