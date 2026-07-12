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
        $excludeBos = isset($filters['exclude_bos']) ? (bool) $filters['exclude_bos'] : session('dashboard_exclude_bos', true);
        $excludeInvestasi = isset($filters['exclude_investasi']) ? (bool) $filters['exclude_investasi'] : session('dashboard_exclude_investasi', true);
        $onlyBos = isset($filters['only_bos']) ? (bool) $filters['only_bos'] : session('dashboard_only_bos', false);
        $onlyInvestasi = isset($filters['only_investasi']) ? (bool) $filters['only_investasi'] : session('dashboard_only_investasi', false);

        $query = AnggaranProgramKerja::query()
            ->whereHas('tanggalPelaksanaanKegiatan');

        if ($onlyBos) {
            $query->whereHas('sumberDana', function ($query) {
                $query->where('slug', 'bos');
            });
        } elseif ($excludeBos) {
            $query->whereDoesntHave('sumberDana', function ($query) {
                $query->where('slug', 'bos');
            });
        }

        QueryUtils::applyAccessControl($query, 'programKerja', false);

        $query->whereHas('programKerja', function ($q) use ($filters, $excludeInvestasi, $onlyInvestasi) {
            $q->whereNull('deleted_at');

            if ($onlyInvestasi) {
                $q->has('programKerjaInvestasi');
            } elseif ($excludeInvestasi) {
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

    public static function getBudgetStatsOwnerUnit(array $filters = []): Builder
    {
        $query = AnggaranProgramKerja::query()
            ->whereNotNull('id_tanggal_pelaksanaan_kegiatan')
            ->whereDoesntHave('sumberDana', function ($query) {
                $query->where('slug', 'bos');
            });

        QueryUtils::applyAccessControl($query, 'programKerja', false);

        $query->whereHas('programKerja', function ($q) use ($filters) {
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

        return $query;
    }

    public static function getGrandTotalOwnerUnit(array $filters = []): float
    {
        return self::calculateTotal(self::getBudgetStatsOwnerUnit($filters));
    }

    public static function getDeletedBackupLines(array $filters = []): Builder
    {
        $excludeBos = isset($filters['exclude_bos']) ? (bool) $filters['exclude_bos'] : session('dashboard_exclude_bos', true);
        $excludeInvestasi = isset($filters['exclude_investasi']) ? (bool) $filters['exclude_investasi'] : session('dashboard_exclude_investasi', true);
        $onlyBos = isset($filters['only_bos']) ? (bool) $filters['only_bos'] : session('dashboard_only_bos', false);
        $onlyInvestasi = isset($filters['only_investasi']) ? (bool) $filters['only_investasi'] : session('dashboard_only_investasi', false);

        $query = \App\Models\UpdateAnggaranProgramKerja::query()
            ->whereHas('tanggalPelaksanaanKegiatan')
            ->where(function ($q) {
                $q->whereNull('id_anggaran_program_kerja')
                  ->orWhereNotExists(function ($sub) {
                      $sub->select(DB::raw(1))
                          ->from('anggaran_program_kerja')
                          ->whereColumn('anggaran_program_kerja.id', 'update_anggaran_program_kerja.id_anggaran_program_kerja');
                  });
            });

        if ($onlyBos) {
            $query->whereHas('sumberDana', function ($query) {
                $query->where('slug', 'bos');
            });
        } elseif ($excludeBos) {
            $query->whereDoesntHave('sumberDana', function ($query) {
                $query->where('slug', 'bos');
            });
        }

        QueryUtils::applyAccessControl($query, 'programKerja', false);

        $query->whereHas('programKerja', function ($q) use ($filters, $excludeInvestasi, $onlyInvestasi) {
            $q->whereNull('deleted_at');

            if ($onlyInvestasi) {
                $q->has('programKerjaInvestasi');
            } elseif ($excludeInvestasi) {
                $q->doesntHave('programKerjaInvestasi');
            }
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

    public static function getBudgetPhases(array $filters = []): Collection
    {
        $lines = self::getBudgetStats($filters)
            ->with([
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.penggunaanAnggaran',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.realisasiAnggaran',
                'updateAnggaranProgramKerja',
                'itemAnggaran.kategoriItemAnggaran',
                'honorNonEkskurs.pengajuanHonor',
                'rincianItemPencairanAnggarans.pengajuanPencairanAnggaran',
            ])
            ->get();

        $strictPlanning = $filters['strict_planning'] ?? false;

        $eventIdsWithBackup = [];
        $eventIds = $lines->pluck('id_tanggal_pelaksanaan_kegiatan')->filter()->unique()->toArray();
        if (!empty($eventIds)) {
            $eventIdsWithBackup = \App\Models\UpdateAnggaranProgramKerja::whereIn('id_tgl_event', $eventIds)
                ->pluck('id_tgl_event')
                ->unique()
                ->flip()
                ->toArray();
        }

        $mappedLines = $lines->flatMap(function ($line) use ($strictPlanning, $eventIdsWithBackup) {
            $eventHasBackup = isset($eventIdsWithBackup[$line->id_tanggal_pelaksanaan_kegiatan]);

            $design = 0.0;
            if ($eventHasBackup) {
                $design = $line->updateAnggaranProgramKerja ? (float) $line->updateAnggaranProgramKerja->total_budget_line : 0.0;
            } else {
                $design = (float) $line->total_budget_line;
            }

            $planning = $strictPlanning
                ? ($eventHasBackup ? (float) $line->total_budget_line : 0.0)
                : (float) $line->total_budget_line;

            $approvedPencairan = $line->rincianItemPencairanAnggarans
                ->filter(fn($r) => $r->pengajuanPencairanAnggaran?->status_approval === \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                ->sum('jumlah_pengajuan');

            $pelaksanaan = 0.0;
            if ($line->tanggalPelaksanaanKegiatan) {
                foreach ($line->tanggalPelaksanaanKegiatan->tanggalFrekuensiPelaksanaanProject as $freq) {
                    $pelaksanaan += $freq->penggunaanAnggaran
                        ->where('id_item_anggaran', $line->id_item_anggaran)
                        ->sum('jumlah');
                }
            }

            $realisasi = 0.0;
            if ($line->tanggalPelaksanaanKegiatan) {
                foreach ($line->tanggalPelaksanaanKegiatan->tanggalFrekuensiPelaksanaanProject as $freq) {
                    $realisasi += $freq->realisasiAnggaran
                        ->where('id_item_anggaran', $line->id_item_anggaran)
                        ->sum('total');
                }
            }

            $categoryName = $line->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? 'Lainnya';
            $date = $line->tanggalPelaksanaanKegiatan?->tanggal_mulai_kegiatan;
            $eventMonthName = $date ? Carbon::parse($date)->translatedFormat('F') : 'Tidak Diketahui';
            $eventMonthNum = $date ? (int) Carbon::parse($date)->format('m') : 99;

            // Group approved honors by their administrative month
            $honorsByMonth = $line->honorNonEkskurs
                ->filter(fn($h) => $h->pengajuanHonor?->status_approval === \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE)
                ->groupBy(fn($h) => (int) ($h->pengajuanHonor?->bulan ?? 0));

            $results = [];

            // 1. The base event month record (holds desain, perencanaan, approvedPencairan, and any honor in the same month)
            $eventMonthApprovedHonor = 0.0;
            if ($honorsByMonth->has($eventMonthNum)) {
                $eventMonthApprovedHonor = (float) $honorsByMonth->get($eventMonthNum)->sum('jumlah_honor');
                $honorsByMonth->forget($eventMonthNum);
            }

            $results[] = [
                'category' => $categoryName,
                'month_name' => $eventMonthName,
                'month_num' => $eventMonthNum,
                'desain' => $design,
                'perencanaan' => $planning,
                'persiapan' => (float) $approvedPencairan + $eventMonthApprovedHonor,
                'pelaksanaan' => (float) $pelaksanaan,
                'pelaporan' => $eventMonthApprovedHonor + (float) $realisasi,
            ];

            // 2. Extra records for other months that have approved honors
            foreach ($honorsByMonth as $monthNum => $honors) {
                if ($monthNum <= 0 || $monthNum > 12) {
                    continue;
                }
                $monthName = Carbon::create()->month($monthNum)->translatedFormat('F');
                $honorAmount = (float) $honors->sum('jumlah_honor');

                $results[] = [
                    'category' => $categoryName,
                    'month_name' => $monthName,
                    'month_num' => $monthNum,
                    'desain' => 0.0,
                    'perencanaan' => 0.0,
                    'persiapan' => $honorAmount,
                    'pelaksanaan' => 0.0,
                    'pelaporan' => $honorAmount,
                ];
            }

            return $results;
        });

        $deletedLines = self::getDeletedBackupLines($filters)
            ->with([
                'tanggalPelaksanaanKegiatan',
                'itemAnggaran.kategoriItemAnggaran',
            ])
            ->get();

        $mappedDeletedLines = $deletedLines->flatMap(function ($line) {
            $categoryName = $line->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? 'Lainnya';
            $date = $line->tanggalPelaksanaanKegiatan?->tanggal_mulai_kegiatan;
            $eventMonthName = $date ? Carbon::parse($date)->translatedFormat('F') : 'Tidak Diketahui';
            $eventMonthNum = $date ? (int) Carbon::parse($date)->format('m') : 99;

            return [[
                'category' => $categoryName,
                'month_name' => $eventMonthName,
                'month_num' => $eventMonthNum,
                'desain' => (float) $line->total_budget_line,
                'perencanaan' => 0.0,
                'persiapan' => 0.0,
                'pelaksanaan' => 0.0,
                'pelaporan' => 0.0,
            ]];
        });

        return $mappedLines->concat($mappedDeletedLines);
    }

    public static function getBudgetPhasesPerCategory(array $filters = []): Collection
    {
        return self::getBudgetPhases($filters)
            ->groupBy('category')
            ->map(fn($group, $categoryName) => [
                'name' => $categoryName,
                'desain' => $group->sum('desain'),
                'perencanaan' => $group->sum('perencanaan'),
                'persiapan' => $group->sum('persiapan'),
                'pelaksanaan' => $group->sum('pelaksanaan'),
                'pelaporan' => $group->sum('pelaporan'),
                'total' => $group->sum('desain') + $group->sum('perencanaan') + $group->sum('persiapan') + $group->sum('pelaksanaan') + $group->sum('pelaporan'),
            ])
            ->sortByDesc('total')
            ->values();
    }

    public static function getBudgetPhasesPerMonth(array $filters = []): Collection
    {
        return self::getBudgetPhases($filters)
            ->groupBy('month_name')
            ->map(fn($group, $monthName) => [
                'name' => $monthName,
                'month_num' => $group->first()['month_num'],
                'desain' => $group->sum('desain'),
                'perencanaan' => $group->sum('perencanaan'),
                'persiapan' => $group->sum('persiapan'),
                'pelaksanaan' => $group->sum('pelaksanaan'),
                'pelaporan' => $group->sum('pelaporan'),
            ])
            ->sortBy(fn($item) => \App\Enums\Bulan::tryFrom($item['month_num'])?->getUrutanTahunAjaran() ?? 99)
            ->values();
    }
}
