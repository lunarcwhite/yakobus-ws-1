<?php

namespace App\Utils;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\AnggaranProgramKerja;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TujuanStrategis;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Slug\PicProject;
use App\Models\TanggalPelaksanaanKegiatan;


class QueryUtils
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

        self::applyAccessControl($query, 'programKerja');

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
            // Sesuaikan nama tabel dan foreign key di bawah ini dengan skema database Anda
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

    /**
     * OPTIMASI 3: getProkerPerUnit
     * Menggunakan withCount() agar hanya 1 query untuk seluruh organisasi.
     */
    public static function getProkerPerUnit(array $filters = []): Collection
    {
        $user = auth()->user();

        return Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])
            ->withCount(['programKerja' => function ($q) use ($filters, $user) {
                // Terapkan filter status jika ada
                if (isset($filters['status_approval'])) {
                    $q->where('status_approval', $filters['status_approval']);
                }

                // Jika bukan admin, pastikan hanya menghitung milik sendiri atau undangan
                if (!$user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                    $q->where('id_organization', $user->id_organization);
                }
            }])
            ->get()
            ->map(fn($org) => [
                'name'  => $org->nama_organization,
                'count' => $org->program_kerja_count,
            ])
            ->sortByDesc('count')
            ->values();
    }

    /**
     * ACCESS CONTROL LOGIC (ACL)
     */
    /**
     * ACCESS CONTROL LOGIC (ACL)
     * Ubah Builder menjadi mixed atau gunakan interface yang lebih luas
     */
    public static function applyAccessControl($query, ?string $relationToProgram = null)
    {
        // Pastikan kita bekerja dengan query builder dari relasi jika yang diberikan adalah relasi
        // Namun biasanya Laravel otomatis menangani ini jika kita langsung merantai query.

        $user = Auth::user();
        if (!$user || $user->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN'])) return $query;

        $userOrgId = $user->id_organization;

        // Tambahkan pengecekan ini untuk keamanan
        $query->where(function ($group) use ($userOrgId, $relationToProgram, $user, $query) {
            $hasSpecialRole = false;

            // 1. PIC Project Access
            if ($user->hasRole('PIC') && !$user->hasRole(['KEPALA_UNIT', 'UNIT'])) {
                $hasSpecialRole = true;
                $path = $relationToProgram ? "{$relationToProgram}.aktor" : 'aktor';
                $group->where(function ($group) use ($path, $user) {
                    $group->where(function ($q) use ($path, $user) {
                        $q->whereHas($path, function ($sq) use ($user) {
                            $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                ->where('id_peran', PicProject::getId());
                        });
                    });
                });
            }

            // 2. PIC Event Access
            if ($user->hasRole('PIC_EVENT') && !$user->hasRole(['KEPALA_UNIT', 'UNIT'])) {
                $eventCondition = function ($q) use ($query, $user, $relationToProgram) {
                    if ($query->getModel() instanceof TanggalPelaksanaanKegiatan) {
                        $q->whereHas('employee', fn($e) => $e->where('user_id', $user->id));
                    } else {
                        $path = 'tanggalPelaksanaanKegiatan';
                        if ($relationToProgram && !method_exists($query->getModel(), 'tanggalPelaksanaanKegiatan')) {
                            $path = $relationToProgram . '.tanggalPelaksanaanKegiatan';
                        }
                        $q->whereHas($path, function ($sq) use ($user) {
                            $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id));
                        });
                    }
                };

                if ($hasSpecialRole) {
                    $group->orWhere($eventCondition);
                } else {
                    $group->where($eventCondition);
                    $hasSpecialRole = true;
                }
            }

            // 3. Default Organization Access (if no special roles)
            if (!$hasSpecialRole) {
                if ($relationToProgram) {
                    $group->whereHas($relationToProgram, fn($q) => $q->where('id_organization', $userOrgId));
                } else {
                    $group->where('id_organization', $userOrgId);
                }

                $activityPath = $relationToProgram ? "{$relationToProgram}.penjadwalanAktivitas" : 'penjadwalanAktivitas';
                $group->orWhereHas($activityPath, function ($q) use ($userOrgId) {
                    $q->whereHas('approvals', fn($aq) => $aq->where('unit_id', $userOrgId)->where('status', 'approved'));
                });
            }
        });

        return $query;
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

    public static function getProgramKerjaStats(array $filters = []): Builder
    {
        $user = auth()->user();
        $programKerja = ProgramKerja::query();
        $query = self::applyAccessControl($programKerja);

        if (!empty($filters['organization_id'])) {
            $query->where('id_organization', $filters['organization_id']);
        } else if (!$user->hasRole(['PLH', 'SUPER_ADMIN', 'PIC'])) {
            $query->where('id_organization', $user->id_organization);
        }

        if (isset($filters['status_approval'])) {
            if (is_array($filters['status_approval'])) {
                $query->whereIn('status_approval', $filters['status_approval']);
            } else {
                $query->where('status_approval', $filters['status_approval']);
            }
        }

        return $query;
    }

    public static function getTujuanStrategisStats(): Builder
    {
        $user = auth()->user();
        $isPrivileged = $user->hasRole(['PLH', 'SUPER_ADMIN']);

        return TujuanStrategis::query()
            ->withCount(['programKerja' => function ($query) use ($user, $isPrivileged) {
                if (!$isPrivileged) {
                    $query->where('id_organization', $user->id_organization);
                }
            }])
            ->when($isPrivileged, function ($query) {
                $query->with(['programKerja.organization' => function ($q) {
                    $q->select('id', 'nama_organization');
                }]);
            });
    }

    public static function getCountTujuanWithPrograms(): int
    {
        return self::getTujuanStrategisStats()
            ->having('program_kerja_count', '>', 0)
            ->get() // Dapatkan collection dulu untuk menghitung count dari query withCount + having
            ->count();
    }

    public static function getTrendData(Builder $query, int $days = 7): array
    {
        $data = $query->clone()
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $trend[] = $data[$date] ?? 0;
        }

        return $trend;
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
