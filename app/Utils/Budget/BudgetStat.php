<?php

namespace App\Utils\Budget;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Models\AnggaranProgramKerja;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class BudgetStat
{
    protected const BUDGET_FORMULA = "q1_kuantitas * q2_frekuensi * q3_volume * harga_satuan";

    /**
     * MASTER FILTER: Dasar query anggaran
     */
    public static function getBudgetStats(array $filters = []): Builder
    {
        $excludeBos = session('dashboard_exclude_bos', true);
        $excludeInvestasi = session('dashboard_exclude_investasi', true);

        $query = AnggaranProgramKerja::query()
            ->whereNotNull('id_tanggal_pelaksanaan_kegiatan');

        if ($excludeBos) {
            $query->whereDoesntHave('sumberDana', function ($query) {
                $query->where('slug', 'bos');
            });
        }

        QueryUtils::applyAccessControl($query, 'programKerja', true);

        $query->whereHas('programKerja', function ($q) use ($filters, $excludeInvestasi) {
            $q->whereNull('deleted_at');

            if ($excludeInvestasi) {
                $q->doesntHave('programKerjaInvestasi');
            }
            // ---------------------------
            if (!empty($filters['organization_id'])) {
                $q->where('id_organization', $filters['organization_id']);
            }
            if (isset($filters['status_approval']) && $filters['status_approval'] !== '') {
                $q->where('status_approval', $filters['status_approval']);
            }
            if (!empty($filters['id_program_kerja'])) {
                $q->where('program_kerja.id', $filters['id_program_kerja']);
            }
        });

        if (!empty($filters['kategori_id'])) {
            $query->whereHas('itemAnggaran', function ($q) use ($filters) {
                $q->where('kategori_item_anggaran_id', $filters['kategori_id']);
            });
        }

        if (!empty($filters['bulan'])) {
            $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($filters) {
                $q->whereMonth('tanggal_mulai_kegiatan', $filters['bulan']);
            });
        }

        return $query;
    }

    public static function calculateTotal(Builder $query): float
    {
        return (float) $query->sum(DB::raw(self::BUDGET_FORMULA));
    }

    public static function getGrandTotal(array $filters = []): float
    {
        return self::calculateTotal(self::getBudgetStats($filters));
    }

    /**
     * OPTIMASI 1: getBudgetPerCategory
     * Menggunakan with() dan sum() manual dari collection agar hanya 2 query ke DB.
     */
    public static function getBudgetPerCategory(array $filters = []): Collection
    {
        return self::getBudgetStats($filters)
            ->join('item_anggaran', 'anggaran_program_kerja.id_item_anggaran', '=', 'item_anggaran.id')
            ->join('kategori_item_anggaran', 'item_anggaran.kategori_item_anggaran_id', '=', 'kategori_item_anggaran.id')
            ->select(
                'kategori_item_anggaran.nama_kategori_item_anggaran as name',
                DB::raw("SUM(" . self::BUDGET_FORMULA . ") as total")
            )
            ->groupBy('kategori_item_anggaran.id', 'kategori_item_anggaran.nama_kategori_item_anggaran')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * OPTIMASI 2: getBudgetPerUnit
     * Menggunakan query tunggal dengan GROUP BY untuk efisiensi maksimal.
     */
    public static function getBudgetPerUnit(array $filters = []): Collection
    {
        return self::getBudgetStats($filters)
            ->join('program_kerja', 'anggaran_program_kerja.id_program_kerja', '=', 'program_kerja.id')
            ->join('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->select(
                'organization.nama_organization as name',
                DB::raw("SUM(" . self::BUDGET_FORMULA . ") as total")
            )
            ->whereNotIn('organization.nama_organization', ['Executive Director', 'FO'])
            ->groupBy('organization.id', 'organization.nama_organization')
            ->orderByDesc('total')
            ->get();
    }

    // Fungsi getBudgetPerMonth dan getBudgetPerProject sudah cukup optimal karena menggunakan DB Select & GroupBy.

    public static function getBudgetPerMonth(array $filters = []): Collection
    {
        return self::getBudgetStats($filters)
            ->join('tanggal_pelaksanaan_kegiatan', 'anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
            ->select(
                DB::raw("MONTH(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan) as bulan"),
                DB::raw("SUM(" . self::BUDGET_FORMULA . ") as total")
            )
            ->groupBy('bulan')->orderBy('bulan')->get()
            ->map(fn($item) => [
                'name' => Carbon::create()->month($item->bulan)->translatedFormat('F'),
                'total' => (float) $item->total
            ]);
    }

    public static function getBudgetPerProject(array $filters = []): Collection
    {
        $query = self::getBudgetStats($filters)
            ->join('program_kerja', 'anggaran_program_kerja.id_program_kerja', '=', 'program_kerja.id')
            ->select('program_kerja.nama_program_kerja', DB::raw("SUM(" . self::BUDGET_FORMULA . ") as total"))
            ->groupBy('program_kerja.id', 'program_kerja.nama_program_kerja')
            ->orderByDesc('total');

        if (empty($filters['id_program_kerja'])) $query->limit(10);

        return $query->get()->map(fn($item) => [
            'name' => $item->nama_program_kerja,
            'total' => (float) $item->total
        ]);
    }

    /**
     * KHUSUS: Total budget milik unit (owner only).
     * Tidak memakai ACL undangan. Angka mentah saja.
     */
    public static function getBudgetStatsOwnerUnit(array $filters = []): Builder
    {
        return AnggaranProgramKerja::query()
            ->whereNotNull('id_tanggal_pelaksanaan_kegiatan')
            ->whereDoesntHave('sumberDana', function ($query) {
                $query->where('slug', 'bos');
            })
            ->whereHas('programKerja', function ($q) use ($filters) {
                $q->whereNull('deleted_at');
                // Mengecualikan program kerja yang memiliki relasi investasi
                $q->doesntHave('programKerjaInvestasi');
                // ---------------------------
                // wajib orgId (owner)
                if (! empty($filters['organization_id'])) {
                    $q->where('id_organization', $filters['organization_id']);
                }

                // exclude statuses (bukan pending + bukan reject)
                if (! empty($filters['exclude_statuses'])) {
                    $q->whereIn('status_approval', $filters['exclude_statuses']);
                }
            });
    }

    public static function getGrandTotalOwnerUnit(array $filters = []): float
    {
        $cacheKey = 'grand_total_owner_' . md5(json_encode($filters));

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addMinutes(10), function () use ($filters) {
            return self::calculateTotal(self::getBudgetStatsOwnerUnit($filters));
        });
    }
}
