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
        $excludeBos = (bool) ($filters['exclude_bos'] ?? true);
        $excludeInvestasi = (bool) ($filters['exclude_investasi'] ?? true);
        $onlyBos = (bool) ($filters['only_bos'] ?? false);
        $onlyInvestasi = (bool) ($filters['only_investasi'] ?? false);

        $query = AnggaranProgramKerja::query();

        if (!empty($filters['tahun_pelajaran'])) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            });
        } else {
            $query->whereHas('tanggalPelaksanaanKegiatan');
        }

        BudgetPhaseCalculator::applyBosFilter($query, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);

        QueryUtils::applyAccessControl($query, 'programKerja', false);

        $query->whereHas('programKerja', function ($q) use ($filters, $excludeInvestasi, $onlyInvestasi) {
            $q->whereNull('deleted_at');

            if (!empty($filters['tahun_pelajaran'])) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                  ->where('id_tahun_pelajaran', $filters['tahun_pelajaran']);
            }

            BudgetPhaseCalculator::applyInvestasiFilter($q, $excludeInvestasi, $onlyInvestasi, null);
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
            ->whereNotNull('id_tanggal_pelaksanaan_kegiatan');

        if (!empty($filters['tahun_pelajaran'])) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }

        BudgetPhaseCalculator::applyBosFilter($query, 'anggaran_program_kerja.id_sumber_dana', true, false);

        QueryUtils::applyAccessControl($query, 'programKerja', false);

        $query->whereHas('programKerja', function ($q) use ($filters) {
            $q->whereNull('deleted_at');

            if (!empty($filters['tahun_pelajaran'])) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                  ->where('id_tahun_pelajaran', $filters['tahun_pelajaran']);
            }

            // Mengecualikan program kerja yang memiliki relasi investasi
            BudgetPhaseCalculator::applyInvestasiFilter($q, true, false, null);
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
        $excludeBos = (bool) ($filters['exclude_bos'] ?? true);
        $excludeInvestasi = (bool) ($filters['exclude_investasi'] ?? true);
        $onlyBos = (bool) ($filters['only_bos'] ?? false);
        $onlyInvestasi = (bool) ($filters['only_investasi'] ?? false);

        $query = \App\Models\UpdateAnggaranProgramKerja::query();

        if (!empty($filters['tahun_pelajaran'])) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            });
        } else {
            $query->whereHas('tanggalPelaksanaanKegiatan');
        }

        $query->where(function ($q) {
            $q->whereNull('id_anggaran_program_kerja')
              ->orWhereNotExists(function ($sub) {
                  $sub->select(DB::raw(1))
                      ->from('anggaran_program_kerja')
                      ->whereColumn('anggaran_program_kerja.id', 'update_anggaran_program_kerja.id_anggaran_program_kerja');
              });
        });

        BudgetPhaseCalculator::applyBosFilter($query, 'update_anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);

        QueryUtils::applyAccessControl($query, 'programKerja', false);

        $query->whereHas('programKerja', function ($q) use ($filters, $excludeInvestasi, $onlyInvestasi) {
            $q->whereNull('deleted_at');

            if (!empty($filters['tahun_pelajaran'])) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                  ->where('id_tahun_pelajaran', $filters['tahun_pelajaran']);
            }

            BudgetPhaseCalculator::applyInvestasiFilter($q, $excludeInvestasi, $onlyInvestasi, null);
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
        $strictPlanning = $filters['strict_planning'] ?? false;
        $approvedPreparation = (bool) ($filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($filters['approved_reporting'] ?? true);
        $excludeBos = (bool) ($filters['exclude_bos'] ?? true);
        $onlyBos = (bool) ($filters['only_bos'] ?? false);

        $persiapanSubquery = BudgetPhaseCalculator::getPersiapanBudgetSubquery($excludeBos, $onlyBos, $approvedPreparation);

        $pelaksanaanSubquery = BudgetPhaseCalculator::getExecutionBudgetSubquery($excludeBos, $onlyBos);

        $realisasiSubquery = BudgetPhaseCalculator::getRealisasiBudgetSubquery($excludeBos, $onlyBos, $approvedReporting);

        // Query basis: AnggaranProgramKerja dengan join ke tabel-tabel yang diperlukan
        // Join tanggal_pelaksanaan_kegiatan TANPA alias agar subquery (yang refer ke 'tanggal_pelaksanaan_kegiatan.id') tetap valid
        // uapk LEFT JOIN dengan BOS filter — menyamakan logika dengan subquery chart (mis. getDesignBudgetSubquery)
        $linesQuery = self::getBudgetStats($filters)
            ->join('tanggal_pelaksanaan_kegiatan', 'anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
            ->leftJoin('update_anggaran_program_kerja as uapk', function ($join) use ($excludeBos, $onlyBos) {
                $join->on('anggaran_program_kerja.id', '=', 'uapk.id_anggaran_program_kerja');
                if ($onlyBos) {
                    $join->whereIn('uapk.id_sumber_dana', function ($q) {
                        $q->select('id')->from('sumber_danas')->where('slug', 'bos');
                    });
                } elseif ($excludeBos) {
                    $join->where(function ($w) {
                        $w->whereNull('uapk.id_sumber_dana')
                          ->orWhereNotIn('uapk.id_sumber_dana', function ($q) {
                              $q->select('id')->from('sumber_danas')->where('slug', 'bos');
                          });
                    });
                }
            })
            ->select(
                'anggaran_program_kerja.*',
                'tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan',
                'uapk.total_budget_line as backup_total',
            )
            ->addSelect([
                'budget_persiapan' => $persiapanSubquery,
                'budget_pelaksanaan' => $pelaksanaanSubquery,
                'budget_realisasi' => $realisasiSubquery,
            ]);

        if (!empty($filters['tahun_pelajaran'])) {
            $linesQuery->with([
                'itemAnggaran.kategoriItemAnggaran',
                'honorNonEkskurs' => fn($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class),
                'honorNonEkskurs.pengajuanHonor' => fn($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class),
            ]);
        } else {
            $linesQuery->with([
                'itemAnggaran.kategoriItemAnggaran',
                'honorNonEkskurs.pengajuanHonor',
            ]);
        }

        $lines = $linesQuery->get();

        // Pre-compute per-event SQL subquery totals untuk menghindari duplikasi.
        // Subquery (budget_persiapan/budget_pelaksanaan/budget_realisasi) scope-nya
        // ke tanggal_pelaksanaan_kegiatan.id — jadi nilainya per-event, bukan per-line.
        // Karena query basis adalah AnggaranProgramKerja (budget line), nilai yang sama
        // muncul di setiap baris milik event yang sama → harus didistribusikan proporsional.
        $eventSubqueryTotals = [];
        foreach ($lines->groupBy('id_tanggal_pelaksanaan_kegiatan') as $eventId => $group) {
            $totalPl = $group->sum('total_budget_line');
            $eventSubqueryTotals[$eventId] = [
                'persiapan' => (float) ($group->first()->budget_persiapan ?? 0),
                'pelaksanaan' => (float) ($group->first()->budget_pelaksanaan ?? 0),
                'realisasi' => (float) ($group->first()->budget_realisasi ?? 0),
                'total_planning' => $totalPl,
                'line_count' => $group->count(),
            ];
        }

        // Event IDs yang punya backup (untuk logika desain/planning), dengan BOS filter
        $eventIdsWithBackup = [];
        $eventIds = $lines->pluck('id_tanggal_pelaksanaan_kegiatan')->filter()->unique()->toArray();
        if (!empty($eventIds)) {
            $backupQuery = \App\Models\UpdateAnggaranProgramKerja::whereIn('id_tgl_event', $eventIds);
            if (!empty($filters['tahun_pelajaran'])) {
                $backupQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            }
            BudgetPhaseCalculator::applyBosFilter($backupQuery, 'update_anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
            $eventIdsWithBackup = $backupQuery
                ->pluck('id_tgl_event')
                ->unique()
                ->flip()
                ->toArray();
        }

        $mappedLines = $lines->flatMap(function ($line) use ($strictPlanning, $eventIdsWithBackup, $eventSubqueryTotals, $approvedReporting) {
            $eventId = $line->id_tanggal_pelaksanaan_kegiatan;
            $eventSub = $eventSubqueryTotals[$eventId] ?? null;
            $eventHasBackup = isset($eventIdsWithBackup[$eventId]);

            // Desain: dari SQL backup_total + logika eventHasBackup (jika tanpa backup fisik, baris 'Planning' tidak dihitung sebagai Desain)
            $design = $eventHasBackup
                ? (float) ($line->backup_total ?? 0)
                : (($line->input_phase === 'Planning') ? 0.0 : (float) $line->total_budget_line);

            // Perencanaan: dari SQL total_budget_line + logika strictPlanning
            $planning = $strictPlanning
                ? ($eventHasBackup ? (float) $line->total_budget_line : 0.0)
                : (float) $line->total_budget_line;

            // Distribusi proporsional nilai subquery per-event ke setiap budget line
            if ($eventSub && $eventSub['total_planning'] > 0) {
                $porsi = (float) $line->total_budget_line / $eventSub['total_planning'];
            } elseif ($eventSub && $eventSub['line_count'] > 0) {
                $porsi = 1.0 / $eventSub['line_count'];
            } else {
                $porsi = 1.0;
            }

            $persiapanSql = ($eventSub['persiapan'] ?? 0) * $porsi;
            $pelaksanaanSql = ($eventSub['pelaksanaan'] ?? 0) * $porsi;
            $realisasiSql = ($eventSub['realisasi'] ?? 0) * $porsi;

            // Category & Month dari join/eager load
            $categoryName = $line->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? 'Lainnya';
            $date = $line->tanggal_mulai_kegiatan;
            $eventMonthName = $date ? Carbon::parse($date)->translatedFormat('F') : 'Tidak Diketahui';
            $eventMonthNum = $date ? (int) Carbon::parse($date)->format('m') : 99;

            // Group honors by their administrative month
            $honorsByMonth = $line->honorNonEkskurs
                ->filter(function ($h) use ($approvedReporting) {
                    return !$approvedReporting || $h->pengajuanHonor?->status_approval === \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE;
                })
                ->groupBy(fn($h) => (int) ($h->pengajuanHonor?->bulan ?? 0));

            $results = [];

            // 1. Base event month record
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
                'persiapan' => $persiapanSql + $eventMonthApprovedHonor,
                'pelaksanaan' => $pelaksanaanSql,
                'pelaporan' => $eventMonthApprovedHonor + $realisasiSql,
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

        $honorEkskurLines = self::getHonorEkskurBudgetPhases($filters);
        $honorBinaPrestasiAndPMLines = self::getBinaPrestasiAndPendalamanMateriBudgetPhases($filters);

        return $mappedLines
            ->concat($mappedDeletedLines)
            ->concat($honorEkskurLines)
            ->concat($honorBinaPrestasiAndPMLines);
    }

    /**
     * Mendapatkan ranking jenjang/unit untuk menentukan unit 'adik' yang berhak atas alokasi budget transport.
     * Urutan jenjang: TK/Daycare (1 - paling adik) < SD (2) < SMP (3) < SMA (4 - paling kakak).
     */
    public static function getUnitHierarchyRank(?int $orgId = null, ?string $unitName = null): int
    {
        $name = strtoupper(trim((string) $unitName));
        if ($orgId === 1 || $name === 'TK' || $orgId === 5 || $name === 'DC' || $name === 'DAYCARE') {
            return 1;
        }
        if ($orgId === 2 || $name === 'SD') {
            return 2;
        }
        if ($orgId === 3 || $name === 'SMP') {
            return 3;
        }
        if ($orgId === 4 || $name === 'SMA') {
            return 4;
        }

        return 99;
    }

    /**
     * Mengambil dan memetakan Honor Ekstrakurikuler ke budget phase (Persiapan dan Pelaporan).
     * Jika pelatih dan tanggal yang sama ada di beberapa unit berbeda (bentrok),
     * budget transport diambil/dibebankan ke unit adiknya (TK > SD > SMP > SMA).
     */
    public static function getHonorEkskurBudgetPhases(array $filters = []): Collection
    {
        $approvedReporting = (bool) ($filters['approved_reporting'] ?? true);
        $kategoriHonorId = SisaBudgetHelper::kategoriHonorId();

        // Jika filter kategori aktif dan bukan kategori honor, lewati
        if (!empty($filters['kategori_id']) && $kategoriHonorId && (int) $filters['kategori_id'] !== (int) $kategoriHonorId) {
            return collect();
        }

        $query = \App\Models\HonorEkskur::query()
            ->with(['pengajuanHonor', 'programKerja.organization', 'organization', 'employee']);

        if (!empty($filters['tahun_pelajaran'])) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('programKerja', function ($q) use ($filters) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $filters['tahun_pelajaran']);
                });
        }

        if (isset($filters['status_approval']) && $filters['status_approval'] !== '') {
            $query->whereHas('programKerja', function ($q) use ($filters) {
                $q->where('status_approval', $filters['status_approval']);
            });
        }

        if ($approvedReporting) {
            $query->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
            });
        } else {
            $query->whereDoesntHave('pengajuanHonor', function ($q) {
                $q->where('status_approval', \App\Enums\StatusApprovalProposal::DIREJECT_FINANCE);
            });
        }

        if (!empty($filters['bulan'])) {
            $b = $filters['bulan'];
            $query->where(function ($q) use ($b) {
                $q->where('bulan', $b)
                  ->orWhereHas('pengajuanHonor', fn($ph) => $ph->where('bulan', $b));
            });
        }

        $honors = $query->get();

        if ($honors->isEmpty()) {
            return collect();
        }

        $feeTransportVal = (float) (\App\Models\FeeTransport::first()?->jumlah ?? 60000);

        // Helper untuk identifikasi unik pelatih
        $getCoachKey = function ($h) {
            if (!empty($h->id_employee)) {
                return 'emp_' . $h->id_employee;
            }
            if (!empty($h->pelatih_id)) {
                return 'pel_' . $h->pelatih_id;
            }
            $name = $h->pengajuanHonor?->nama_employee ?? $h->guru_pendukung_api ?? $h->employee?->nama ?? '';
            if (!empty($name)) {
                return 'name_' . strtolower(trim($name));
            }
            return 'honor_' . $h->id;
        };

        // Helper untuk identifikasi tanggal pertemuan
        $getDateKey = function ($h) {
            if ($h->tanggal_pertemuan) {
                return Carbon::parse($h->tanggal_pertemuan)->format('Y-m-d');
            }
            if ($h->pengajuanHonor?->tanggal) {
                try {
                    return Carbon::parse($h->pengajuanHonor->tanggal)->format('Y-m-d');
                } catch (\Throwable $e) {
                }
            }
            return null;
        };

        // Helper untuk ranking hierarki unit
        $getUnitRank = function ($h) {
            $orgId = $h->id_organization ?? $h->programKerja?->id_organization;
            $unitName = $h->unit ?? $h->organization?->nama_organization ?? $h->programKerja?->organization?->nama_organization;
            return self::getUnitHierarchyRank($orgId, $unitName);
        };

        // Kelompokkan data bertanggal vs tidak bertanggal
        $datedGroups = [];
        $undatedHonors = [];

        foreach ($honors as $h) {
            $dateKey = $getDateKey($h);
            if ($dateKey) {
                $coachKey = $getCoachKey($h);
                $groupKey = "{$coachKey}|{$dateKey}";
                $datedGroups[$groupKey][] = $h;
            } else {
                $undatedHonors[] = $h;
            }
        }

        // Proses bentrok tanggal & pelatih yang sama di beda unit:
        // Ambil alokasi transport untuk unit adik (rank terendah: TK < SD < SMP < SMA)
        foreach ($datedGroups as $group) {
            $hasTransport = false;
            foreach ($group as $h) {
                $ph = $h->pengajuanHonor;
                $fee = (float) ($h->fee ?? $ph?->fee ?? 0);
                $total = (float) ($ph?->total_amount ?? $fee);
                if (($ph && $ph->transport) || ($total - $fee) >= ($feeTransportVal - 1)) {
                    $hasTransport = true;
                    break;
                }
            }

            usort($group, function ($a, $b) use ($getUnitRank) {
                $rankA = $getUnitRank($a);
                $rankB = $getUnitRank($b);
                if ($rankA !== $rankB) {
                    return $rankA <=> $rankB;
                }
                return $a->id <=> $b->id;
            });

            foreach ($group as $index => $h) {
                $fee = (float) ($h->fee ?? $h->pengajuanHonor?->fee ?? 0);
                if ($index === 0 && $hasTransport) {
                    $h->calculated_amount = $fee + $feeTransportVal;
                } else {
                    $h->calculated_amount = $fee;
                }
            }
        }

        foreach ($undatedHonors as $h) {
            $h->calculated_amount = (float) ($h->pengajuanHonor?->total_amount ?? $h->fee ?? 0);
        }

        // Terapkan filter organization_id, ACL, dan id_program_kerja setelah resolusi transport
        $filteredHonors = $honors;

        $targetOrgId = !empty($filters['organization_id']) ? (int) $filters['organization_id'] : null;
        $allowedOrgIds = QueryUtils::getAllowedOrganizationIds();

        if ($targetOrgId !== null) {
            if ($allowedOrgIds !== null && !in_array($targetOrgId, $allowedOrgIds, true)) {
                return collect();
            }
            $filteredHonors = $filteredHonors->filter(function ($h) use ($targetOrgId) {
                $hOrgId = (int) ($h->id_organization ?? $h->programKerja?->id_organization ?? 0);
                return $hOrgId === $targetOrgId;
            });
        } elseif ($allowedOrgIds !== null) {
            $filteredHonors = $filteredHonors->filter(function ($h) use ($allowedOrgIds) {
                $hOrgId = (int) ($h->id_organization ?? $h->programKerja?->id_organization ?? 0);
                return in_array($hOrgId, $allowedOrgIds, true);
            });
        }

        $user = auth()->user();
        if ($user && $user->hasActiveRole('PIC') && !$user->hasActiveRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $employeeId = $user->employee?->id;
            $filteredHonors = $filteredHonors->filter(function ($h) use ($employeeId) {
                if (!$employeeId || !$h->programKerja) {
                    return false;
                }
                return $h->programKerja->aktor()
                    ->where('id_employee', $employeeId)
                    ->where('id_peran', \App\Slug\PicProject::getId())
                    ->exists();
            });
        }

        if (!empty($filters['id_program_kerja'])) {
            $prokerId = (int) $filters['id_program_kerja'];
            $filteredHonors = $filteredHonors->filter(function ($h) use ($prokerId) {
                return (int) $h->id_program_kerja === $prokerId;
            });
        }

        if ($filteredHonors->isEmpty()) {
            return collect();
        }

        $categoryName = 'Honorarium Kegiatan';

        return $filteredHonors->groupBy(function ($h) {
            $b = $h->pengajuanHonor?->bulan ?? $h->bulan;
            if (is_numeric($b)) {
                return (int) $b;
            }
            if (is_string($b)) {
                foreach (\App\Enums\Bulan::cases() as $case) {
                    if (strcasecmp($case->name, $b) === 0 || strcasecmp($case->getLabel(), $b) === 0) {
                        return $case->value;
                    }
                }
            }
            return (int) $b;
        })->map(function ($group, $monthNum) use ($categoryName) {
            $monthNum = (int) $monthNum;
            $monthName = ($monthNum >= 1 && $monthNum <= 12)
                ? Carbon::create()->month($monthNum)->translatedFormat('F')
                : 'Tidak Diketahui';

            $totalAmount = (float) $group->sum('calculated_amount');

            return [
                'category' => $categoryName,
                'month_name' => $monthName,
                'month_num' => $monthNum,
                'desain' => 0.0,
                'perencanaan' => 0.0,
                'persiapan' => $totalAmount,
                'pelaksanaan' => 0.0,
                'pelaporan' => $totalAmount,
            ];
        })->values();
    }

    /**
     * Mengambil dan memetakan Honor Bina Prestasi (Akademik & Non-Akademik) dan Pendalaman Materi ke budget phase (Persiapan dan Pelaporan).
     */
    public static function getBinaPrestasiAndPendalamanMateriBudgetPhases(array $filters = []): Collection
    {
        $kategoriHonorId = SisaBudgetHelper::kategoriHonorId();
        if (!empty($filters['kategori_id']) && $kategoriHonorId && (int) $filters['kategori_id'] !== (int) $kategoriHonorId) {
            return collect();
        }

        if (!empty($filters['only_bos']) || !empty($filters['only_investasi'])) {
            return collect();
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('pengajuan_honors')) {
            return collect();
        }

        $approvedReporting = (bool) ($filters['approved_reporting'] ?? true);

        $user = auth()->user();
        if ($user && $user->hasActiveRole('PIC') && !$user->hasActiveRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            return collect();
        }

        if (!empty($filters['id_program_kerja'])) {
            return collect();
        }

        $sources = [
            'Bina Prestasi Akademik',
            'Bina Prestasi Non-Akademik',
            'Pendalaman Materi',
        ];

        $query = \App\Models\PengajuanHonor::query()
            ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('source', $sources)
            ->with(['organization']);

        if ($approvedReporting) {
            $query->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
        } else {
            $query->where('status_approval', '!=', \App\Enums\StatusApprovalProposal::DIREJECT_FINANCE);
        }

        $targetOrgId = !empty($filters['organization_id']) ? (int) $filters['organization_id'] : null;
        $allowedOrgIds = QueryUtils::getAllowedOrganizationIds();

        if ($targetOrgId !== null) {
            if ($allowedOrgIds !== null && !in_array($targetOrgId, $allowedOrgIds, true)) {
                return collect();
            }
            $query->where('id_organization', $targetOrgId);
        } elseif ($allowedOrgIds !== null) {
            $query->whereIn('id_organization', $allowedOrgIds);
        }

        if (!empty($filters['bulan'])) {
            $query->where('bulan', $filters['bulan']);
        }

        $tpId = $filters['tahun_pelajaran'] ?? null;
        $tp = $tpId ? \App\Models\TahunPelajaran::withoutGlobalScopes()->find($tpId) : \App\Models\TahunPelajaran::current();

        if ($tp) {
            $startYear = $tp->getStartYear();
            $endYear = $tp->getEndYear();

            $query->where(function ($q) use ($startYear, $endYear) {
                $q->where(function ($sub) use ($startYear) {
                    $sub->whereRaw('(bulan + 0) >= 7')
                        ->where(function ($y) use ($startYear) {
                            $y->where('tahun', $startYear)->orWhereNull('tahun');
                        });
                })->orWhere(function ($sub) use ($endYear) {
                    $sub->whereRaw('(bulan + 0) <= 6')
                        ->where(function ($y) use ($endYear) {
                            $y->where('tahun', $endYear)->orWhereNull('tahun');
                        });
                });
            });
        }

        $honors = $query->get();
        if ($honors->isEmpty()) {
            return collect();
        }

        $categoryName = 'Honorarium Kegiatan';

        return $honors->groupBy(function ($h) {
            $b = $h->bulan;
            if (is_numeric($b)) {
                return (int) $b;
            }
            if (is_string($b)) {
                foreach (\App\Enums\Bulan::cases() as $case) {
                    if (strcasecmp($case->name, $b) === 0 || strcasecmp($case->getLabel(), $b) === 0) {
                        return $case->value;
                    }
                }
            }
            return (int) $b;
        })->map(function ($group, $monthNum) use ($categoryName) {
            $monthNum = (int) $monthNum;
            $monthName = ($monthNum >= 1 && $monthNum <= 12)
                ? Carbon::create()->month($monthNum)->translatedFormat('F')
                : 'Tidak Diketahui';

            $totalAmount = (float) $group->sum('total_amount');

            return [
                'category' => $categoryName,
                'month_name' => $monthName,
                'month_num' => $monthNum,
                'desain' => 0.0,
                'perencanaan' => 0.0,
                'persiapan' => $totalAmount,
                'pelaksanaan' => 0.0,
                'pelaporan' => $totalAmount,
            ];
        })->values();
    }

    /**
     * Mendapatkan total honor non-event (Ekskur + Bina Prestasi + Pendalaman Materi)
     * yang dikelompokkan per nama organisasi/unit.
     * Digunakan oleh BudgetPhaseChartWidget agar total per unit sinkron dengan scorecard.
     *
     * @param array $filters
     * @return Collection<string, float> (Key: nama_organization, Value: total nominal honor)
     */
    public static function getNonEventHonorBudgetPhasesPerUnit(array $filters = []): Collection
    {
        $approvedReporting = (bool) ($filters['approved_reporting'] ?? true);
        $onlyBos = (bool) ($filters['only_bos'] ?? false);
        $onlyInvestasi = (bool) ($filters['only_investasi'] ?? false);

        if ($onlyBos || $onlyInvestasi) {
            return collect();
        }

        $totalsPerUnit = collect();

        // 1. Honor Ekskur per unit (dengan resolusi transport hierarki adik)
        $ekskurQuery = \App\Models\HonorEkskur::query()
            ->with(['pengajuanHonor', 'programKerja.organization', 'organization', 'employee']);

        if (!empty($filters['tahun_pelajaran'])) {
            $ekskurQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereHas('programKerja', function ($q) use ($filters) {
                    $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                      ->where('id_tahun_pelajaran', $filters['tahun_pelajaran']);
                });
        }

        if (isset($filters['status_approval']) && $filters['status_approval'] !== '') {
            $ekskurQuery->whereHas('programKerja', function ($q) use ($filters) {
                $q->where('status_approval', $filters['status_approval']);
            });
        }

        if ($approvedReporting) {
            $ekskurQuery->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
            });
        } else {
            $ekskurQuery->whereDoesntHave('pengajuanHonor', function ($q) {
                $q->where('status_approval', \App\Enums\StatusApprovalProposal::DIREJECT_FINANCE);
            });
        }

        if (!empty($filters['bulan'])) {
            $b = $filters['bulan'];
            $ekskurQuery->where(function ($q) use ($b) {
                $q->where('bulan', $b)
                  ->orWhereHas('pengajuanHonor', fn($ph) => $ph->where('bulan', $b));
            });
        }

        $ekskurHonors = $ekskurQuery->get();

        if ($ekskurHonors->isNotEmpty()) {
            $feeTransportVal = (float) (\App\Models\FeeTransport::first()?->jumlah ?? 60000);

            $getCoachKey = function ($h) {
                if (!empty($h->id_employee)) return 'emp_' . $h->id_employee;
                if (!empty($h->pelatih_id)) return 'pel_' . $h->pelatih_id;
                $name = $h->pengajuanHonor?->nama_employee ?? $h->guru_pendukung_api ?? $h->employee?->nama ?? '';
                if (!empty($name)) return 'name_' . strtolower(trim($name));
                return 'honor_' . $h->id;
            };

            $getDateKey = function ($h) {
                if ($h->tanggal_pertemuan) return Carbon::parse($h->tanggal_pertemuan)->format('Y-m-d');
                if ($h->pengajuanHonor?->tanggal) {
                    try { return Carbon::parse($h->pengajuanHonor->tanggal)->format('Y-m-d'); } catch (\Throwable $e) {}
                }
                return null;
            };

            $getUnitRank = function ($h) {
                $orgId = $h->id_organization ?? $h->programKerja?->id_organization;
                $unitName = $h->unit ?? $h->organization?->nama_organization ?? $h->programKerja?->organization?->nama_organization;
                return self::getUnitHierarchyRank($orgId, $unitName);
            };

            $datedGroups = [];
            $undatedHonors = [];

            foreach ($ekskurHonors as $h) {
                $dateKey = $getDateKey($h);
                if ($dateKey) {
                    $coachKey = $getCoachKey($h);
                    $datedGroups["{$coachKey}|{$dateKey}"][] = $h;
                } else {
                    $undatedHonors[] = $h;
                }
            }

            foreach ($datedGroups as $group) {
                $hasTransport = false;
                foreach ($group as $h) {
                    $ph = $h->pengajuanHonor;
                    $fee = (float) ($h->fee ?? $ph?->fee ?? 0);
                    $total = (float) ($ph?->total_amount ?? $fee);
                    if (($ph && $ph->transport) || ($total - $fee) >= ($feeTransportVal - 1)) {
                        $hasTransport = true;
                        break;
                    }
                }

                usort($group, function ($a, $b) use ($getUnitRank) {
                    $rankA = $getUnitRank($a);
                    $rankB = $getUnitRank($b);
                    if ($rankA !== $rankB) {
                        return $rankA <=> $rankB;
                    }
                    return $a->id <=> $b->id;
                });

                foreach ($group as $index => $h) {
                    $fee = (float) ($h->fee ?? $h->pengajuanHonor?->fee ?? 0);
                    $h->calculated_amount = ($index === 0 && $hasTransport) ? ($fee + $feeTransportVal) : $fee;
                }
            }

            foreach ($undatedHonors as $h) {
                $h->calculated_amount = (float) ($h->pengajuanHonor?->total_amount ?? $h->fee ?? 0);
            }

            $targetOrgId = !empty($filters['organization_id']) ? (int) $filters['organization_id'] : null;
            $allowedOrgIds = QueryUtils::getAllowedOrganizationIds();

            if ($targetOrgId !== null) {
                if ($allowedOrgIds !== null && !in_array($targetOrgId, $allowedOrgIds, true)) {
                    $ekskurHonors = collect();
                } else {
                    $ekskurHonors = $ekskurHonors->filter(function ($h) use ($targetOrgId) {
                        $hOrgId = (int) ($h->id_organization ?? $h->programKerja?->id_organization ?? 0);
                        return $hOrgId === $targetOrgId;
                    });
                }
            } elseif ($allowedOrgIds !== null) {
                $ekskurHonors = $ekskurHonors->filter(function ($h) use ($allowedOrgIds) {
                    $hOrgId = (int) ($h->id_organization ?? $h->programKerja?->id_organization ?? 0);
                    return in_array($hOrgId, $allowedOrgIds, true);
                });
            }

            $user = auth()->user();
            $isPurePic = $user && $user->hasActiveRole('PIC') && !$user->hasActiveRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN']);

            if ($isPurePic) {
                $employeeId = $user->employee?->id;
                $ekskurHonors = $ekskurHonors->filter(function ($h) use ($employeeId) {
                    if (!$employeeId || !$h->programKerja) {
                        return false;
                    }
                    return $h->programKerja->aktor()
                        ->where('id_employee', $employeeId)
                        ->where('id_peran', \App\Slug\PicProject::getId())
                        ->exists();
                });
            }

            foreach ($ekskurHonors as $h) {
                $unitName = $h->organization?->nama_organization 
                    ?? $h->programKerja?->organization?->nama_organization 
                    ?? $h->unit 
                    ?? 'Lainnya';
                $totalsPerUnit[$unitName] = ($totalsPerUnit[$unitName] ?? 0.0) + (float) ($h->calculated_amount ?? 0);
            }
        }

        // 2. Bina Prestasi & Pendalaman Materi per unit
        $user = auth()->user();
        $isPurePic = $user && $user->hasActiveRole('PIC') && !$user->hasActiveRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN']);

        if (!$isPurePic && empty($filters['id_program_kerja'])) {
            $extraSources = [
                'Bina Prestasi Akademik',
                'Bina Prestasi Non-Akademik',
                'Pendalaman Materi',
            ];

            $extraQuery = \App\Models\PengajuanHonor::query()
                ->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->whereIn('source', $extraSources)
                ->with(['organization']);

            if ($approvedReporting) {
                $extraQuery->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE);
            } else {
                $extraQuery->where('status_approval', '!=', \App\Enums\StatusApprovalProposal::DIREJECT_FINANCE);
            }

            $targetOrgId = !empty($filters['organization_id']) ? (int) $filters['organization_id'] : null;
            $allowedOrgIds = QueryUtils::getAllowedOrganizationIds();

            if ($targetOrgId !== null) {
                if ($allowedOrgIds !== null && !in_array($targetOrgId, $allowedOrgIds, true)) {
                    // skip querying extra honors
                } else {
                    $extraQuery->where('id_organization', $targetOrgId);
                    self::applyExtraHonorsToTotals($extraQuery, $filters, $totalsPerUnit);
                }
            } else {
                if ($allowedOrgIds !== null) {
                    $extraQuery->whereIn('id_organization', $allowedOrgIds);
                }
                self::applyExtraHonorsToTotals($extraQuery, $filters, $totalsPerUnit);
            }
        }

        return $totalsPerUnit;
    }

    private static function applyExtraHonorsToTotals(\Illuminate\Database\Eloquent\Builder $extraQuery, array $filters, Collection &$totalsPerUnit): void
    {
        if (!empty($filters['bulan'])) {
            $extraQuery->where('bulan', $filters['bulan']);
        }

        $tpId = $filters['tahun_pelajaran'] ?? null;
        $tp = $tpId ? \App\Models\TahunPelajaran::withoutGlobalScopes()->find($tpId) : \App\Models\TahunPelajaran::current();

        if ($tp) {
            $startYear = $tp->getStartYear();
            $endYear = $tp->getEndYear();

            $extraQuery->where(function ($q) use ($startYear, $endYear) {
                $q->where(function ($sub) use ($startYear) {
                    $sub->whereRaw('(bulan + 0) >= 7')
                        ->where(function ($y) use ($startYear) {
                            $y->where('tahun', $startYear)->orWhereNull('tahun');
                        });
                })->orWhere(function ($sub) use ($endYear) {
                    $sub->whereRaw('(bulan + 0) <= 6')
                        ->where(function ($y) use ($endYear) {
                            $y->where('tahun', $endYear)->orWhereNull('tahun');
                        });
                });
            });
        }

        $extraHonors = $extraQuery->get();
        foreach ($extraHonors as $eh) {
            $unitName = $eh->organization?->nama_organization ?? $eh->unit ?? 'Lainnya';
            $totalsPerUnit[$unitName] = ($totalsPerUnit[$unitName] ?? 0.0) + (float) $eh->total_amount;
        }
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
