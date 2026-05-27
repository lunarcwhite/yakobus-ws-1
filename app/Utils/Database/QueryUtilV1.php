<?php

namespace App\Utils\Database;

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

class QueryUtilV1
{
    /**
     * FORMULA: Konstanta rumus agar jika rumus berubah (misal ditambah pajak), 
     * Anda cukup ubah di satu tempat ini saja.
     */
    protected const BUDGET_FORMULA = "q1_kuantitas * q2_frekuensi * q3_volume * harga_satuan";

    /**
     * MASTER FILTER: Pusat logika query dengan Security (ACL) otomatis.
     */
    public static function getBudgetStats(array $filters = []): Builder
    {
        $query = AnggaranProgramKerja::query();

        // Terapkan keamanan otomatis
        self::applyAccessControl($query, 'programKerja');

        // Filter berbasis relasi Program Kerja
        $query->whereHas('programKerja', function ($q) use ($filters) {
            if (!empty($filters['organization_id'])) {
                $q->where('id_organization', $filters['organization_id']);
            }
            if (isset($filters['status_approval']) && $filters['status_approval'] !== '') {
                $q->where('status_approval', $filters['status_approval']);
            }
            if (!empty($filters['id_program_kerja'])) {
                $q->where('program_kerja.id', $filters['id_program_kerja']);
            }
            if (!empty($filters['tahun'])) {
                $q->where('tahun_anggaran', $filters['tahun']);
            }
        });

        // Filter berbasis relasi Kategori Item
        if (!empty($filters['kategori_id'])) {
            $query->whereHas('itemAnggaran', function ($q) use ($filters) {
                $q->where('kategori_item_anggaran_id', $filters['kategori_id']);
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
     * ACCESS CONTROL LOGIC (ACL)
     */
    public static function applyAccessControl(Builder $query, ?string $relationToProgram = null): Builder
    {
        $user = Auth::user();
        if (!$user || $user->hasRole(['PLH', 'SUPER_ADMIN'])) return $query;

        $userOrgId = $user->id_organization;

        $query->where(function (Builder $group) use ($userOrgId, $relationToProgram, $user) {
            if ($user->hasRole('PIC')) {
                $path = $relationToProgram ? "{$relationToProgram}.aktor" : 'aktor';
                $group->whereHas($path, fn($q) => $q->whereHas('employee', fn($e) => $e->where('user_id', $user->id)));
            } else {
                if ($relationToProgram) {
                    $group->whereHas($relationToProgram, fn($q) => $q->where('id_organization', $userOrgId));
                } else {
                    $group->where('id_organization', $userOrgId);
                }

                $activityPath = $relationToProgram ? "{$relationToProgram}.penjadwalanAktivitas" : 'penjadwalanAktivitas';
                $group->orWhereHas($activityPath, function ($q) use ($userOrgId) {
                    $q->where('kategori', 'cat-2')
                        ->whereHas('approvals', fn($aq) => $aq->where('unit_id', $userOrgId)->where('status', 'approved'));
                });
            }
        });

        return $query;
    }

    // --- FUNGSI DISTRIBUSI UNTUK CHART ---

    public static function getBudgetPerCategory(array $filters = []): Collection
    {
        return KategoriItemAnggaran::all()->map(fn($kategori) => [
            'name'  => $kategori->nama_kategori_item_anggaran,
            'total' => self::calculateTotal(self::getBudgetStats(array_merge($filters, ['kategori_id' => $kategori->id]))),
        ])->sortByDesc('total')->values();
    }

    public static function getBudgetPerUnit(array $filters = []): Collection
    {
        return Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])
            ->get()
            ->map(fn($org) => [
                'name'  => $org->nama_organization,
                'total' => self::calculateTotal(self::getBudgetStats(array_merge($filters, ['organization_id' => $org->id]))),
            ])->sortByDesc('total')->values();
    }

    public static function getBudgetPerMonth(array $filters = []): Collection
    {
        return self::getBudgetStats($filters)
            ->join('tanggal_pelaksanaan_kegiatan', 'anggaran_program_kerja.id_tanggal_pelaksanaan', '=', 'tanggal_pelaksanaan_kegiatan.id')
            ->select(
                DB::raw("MONTH(tanggal_pelaksanaan_kegiatan.tanggal) as bulan"),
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
     * Mengambil Query Program Kerja dengan filter ACL
     */
    public static function getProgramKerjaStats(array $filters = []): Builder
    {
        $user = auth()->user();
        $query = ProgramKerja::query();

        // 1. Logika ACL
        // Jika ada organization_id di filter, gunakan itu (untuk kebutuhan Chart per Unit)
        if (!empty($filters['organization_id'])) {
            $query->where('id_organization', $filters['organization_id']);
        }
        // Jika tidak ada filter org, baru cek Role untuk keamanan dashboard utama
        else if (!$user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $query->where('id_organization', $user->id_organization);
        }

        // 2. Filter Status Approval (Tetap sama)
        if (isset($filters['status_approval'])) {
            if (is_array($filters['status_approval'])) {
                $query->whereIn('status_approval', $filters['status_approval']);
            } else {
                $query->where('status_approval', $filters['status_approval']);
            }
        }

        return $query;
    }

    /**
     * Helper untuk mendapatkan trend data (Sparkline Chart)
     */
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
     * Mengambil jumlah Program Kerja per Unit/Organization.
     */
    public static function getProkerPerUnit(array $filters = []): Collection
    {
        return Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])
            ->get()
            ->map(function ($org) use ($filters) {
                // Kita panggil getProgramKerjaStats yang sudah kita buat sebelumnya
                // Ini memastikan ACL tetap terjaga
                $count = self::getProgramKerjaStats(array_merge($filters, [
                    'organization_id' => $org->id
                ]))->count();

                return [
                    'name'  => $org->nama_organization,
                    'count' => $count,
                ];
            })
            ->sortByDesc('count')
            ->values();
    }

    /**
     * Mengambil Query Tujuan Strategis dengan Count Program Kerja yang ter-filter ACL.
     */
    public static function getTujuanStrategisStats(): Builder
    {
        $user = auth()->user();
        $isPrivileged = $user->hasRole(['PLH', 'SUPER_ADMIN']);

        return TujuanStrategis::query()
            ->withCount(['programKerja' => function ($query) use ($user, $isPrivileged) {
                // Gunakan logika yang sama: Jika bukan PLH/Admin, filter berdasarkan Organisasi
                if (!$isPrivileged) {
                    $query->where('id_organization', $user->id_organization);
                }
            }])
            ->when($isPrivileged, function ($query) {
                // Eager load untuk keperluan distribusi di modal/tooltip
                $query->with(['programKerja.organization' => function ($q) {
                    $q->select('id', 'nama_organization');
                }]);
            });
    }

    /**
     * Menghitung jumlah Tujuan Strategis yang memiliki minimal satu Program Kerja
     * berdasarkan hak akses (ACL).
     */
    public static function getCountTujuanWithPrograms(): int
    {
        // Kita panggil fungsi stats yang sudah ada agar ACL-nya konsisten
        return self::getTujuanStrategisStats()
            ->having('program_kerja_count', '>', 0)
            ->count();
    }
}
