<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Enums\StatusApproval;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use App\Utils\ScheduleConflict\ScheduleConflictChecker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PenjadwalanGlobalApiController extends Controller
{
    public function getCurrentUser(Request $request)
    {
        $user = $request->user();

        return response()->json(
            [
                'success' => true,
                'message' => 'Get current user successfully',
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->name,
                    'role' => $user->getRoleNames()->first() ?? 'User',
                    'unit' => $user->unitName(),
                    'organization' => $user->defaultOrganization(),
                ],
            ],
            200,
        );
    }

    public function getCategories()
    {
        $categories = PenjadwalanKategori::orderBy('priority', 'asc')->get();

        return response()->json(
            [
                'success' => true,
                'message' => 'Get categories successfully',
                'data' => $categories->map(function ($cat) {
                    return [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'color' => $cat->color,
                        'priority' => $cat->priority,
                    ];
                }),
            ],
            200,
        );
    }

    public function getKelas(Request $request)
    {
        try {

            $kelas = Kelas::with(['organization', 'jenjang'])
                ->when($request->has('id_organization'), function ($query) use ($request) {

                    $query->where('id_organization', $request->input('id_organization'));
                })
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Successfully retrieved list of kelas.',
                'data' => $kelas,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve kelas: ' . $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    // TODO: FIX THIS
    public function getConflictedCount(Request $request)
    {
        $user = Auth::user();
        $isSuperUser = $user->hasRole(['SUPER_ADMIN', 'PLH']);
        $userOrgId = $user->organizationId();

        /**
         * 1️⃣ Resolve filter
         */
        $year = $request->year;
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $kategori = $request->kategori;

        /**
         * 2️⃣ Ambil unit (organization)
         */
        $units = Organization::yangDitampilkan()->get();

        /**
         * 3️⃣ Inject filter ke engine (IMPORTANT)
         */
        $engine = app(ConflictMatrixEngine::class);

        // ⚠️ kita override query via closure (biar drop-in tanpa ubah engine besar)
        $engine->eventQueryModifier = function ($query) use (
            $year,
            $startDate,
            $endDate,
            $kategori,
            $userOrgId,
            $isSuperUser
        ) {

            /** FILTER YEAR (range overlap, FIXED) */
            $query->forSchedulingApi();

            if ($year) {
                $query->where(function ($q) use ($year) {
                    $q->whereYear('tanggal_mulai_kegiatan', '<=', $year)
                        ->whereYear('tanggal_selesai_kegiatan', '>=', $year);
                });
            }

            /** FILTER DATE RANGE */
            if ($startDate && $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('tanggal_mulai_kegiatan', [$startDate, $endDate])
                        ->orWhereBetween('tanggal_selesai_kegiatan', [$startDate, $endDate])
                        ->orWhere(function ($q2) use ($startDate, $endDate) {
                            $q2->where('tanggal_mulai_kegiatan', '<=', $startDate)
                                ->where('tanggal_selesai_kegiatan', '>=', $endDate);
                        });
                });
            } else {
                if ($startDate) {
                    $query->where('tanggal_selesai_kegiatan', '>=', $startDate);
                }
                if ($endDate) {
                    $query->where('tanggal_mulai_kegiatan', '<=', $endDate);
                }
            }

            /** FILTER KATEGORI */
            if ($kategori) {
                $query->whereHas('programKerja', function ($q) use ($kategori) {
                    $q->where('kategori', $kategori);
                });
            }
        };

        /**
         * 4️⃣ Hitung konflik
         */
        $conflictedActivityIds = [];
        $conflictedFoundationIds = []; // tetap dipertahankan

        $totalConflicts = 0;

        foreach ($units as $unitA) {
            foreach ($units as $unitB) {

                if ($unitA->id >= $unitB->id) {
                    continue;
                }

                if (!$isSuperUser) {
                    if ($unitA->id != $userOrgId && $unitB->id != $userOrgId) {
                        continue;
                    }
                }

                $rows = $engine->buildConflictsBetween($unitA->id, $unitB->id);

                // 🔥 INI KUNCINYA
                $totalConflicts += count($rows);
            }
        }

        /**
         * 5️⃣ Final count (SAMA seperti API lama)
         */
        $activityCount = count(array_unique($conflictedActivityIds));
        $foundationCount = count(array_unique($conflictedFoundationIds));

        $totalCount = $activityCount + $foundationCount;

        return response()->json([
            'success' => true,
            'message' => 'Conflicted entities count retrieved successfully',
            'data' => [
                'year' => $year ?? 'all',
                'total_conflicts' => $totalConflicts,
                'breakdown' => [
                    'activities' => $totalConflicts, // disamakan
                    'foundation_days' => 0,
                ],
            ],
        ], 200);
    }
    // public function getConflictedCount(Request $request)
    // {
    //     $user = Auth::user();
    //     $isSuperUser = $user->hasRole(['SUPER_ADMIN', 'PLH']);
    //     $userOrgId = $user->id_organization;

    //     // 1. DYNAMICALLY FETCH CATEGORIES BY PRIORITY
    //     // Assuming you want to check activities with priority 1, 2, and 3
    //     $targetKategoris = PenjadwalanKategori::query()
    //         ->whereIn('priority', [1, 2, 3])
    //         ->get(['id', 'priority']);

    //     $targetKategoriIds = $targetKategoris->pluck('id')->toArray();

    //     // --- PREPARE QUERY ---
    //     // Use the dynamically fetched category IDs instead of hardcoded strings
    //     $query = PenjadwalanAktivitas::query()->whereIn('kategori', $targetKategoriIds);

    //     if (! $isSuperUser) {
    //         $query->where(function ($q) use ($userOrgId) {
    //             $q->where('created_by', $userOrgId)->orWhereHas(
    //                 'approvals',
    //                 fn($sub) => $sub->where('unit_id', $userOrgId)->where('status', 'approved')
    //             );
    //         });
    //     }

    //     // Apply Filters...
    //     if ($request->filled('year')) {
    //         $query->where(function ($q) use ($request) {
    //             $q->whereYear('tanggal_mulai', $request->year)
    //                 ->orWhereYear('tanggal_selesai', $request->year);
    //         });
    //     }
    //     if ($request->filled('kategori')) {
    //         $query->where('kategori', $request->kategori);
    //     }
    //     if ($request->filled('start_date')) {
    //         $query->where('tanggal_mulai', '>=', $request->start_date);
    //     }
    //     if ($request->filled('end_date')) {
    //         $query->where('tanggal_selesai', '<=', $request->end_date);
    //     }

    //     $activitiesToCheck = $query->get();

    //     $conflictedActivityIds = [];
    //     $conflictedFoundationIds = [];

    //     // 2. INITIALIZE CHECKER ONCE OUTSIDE THE LOOP (Fixes N+1 / Memory bloat)
    //     $checker = app(ScheduleConflictChecker::class)
    //         ->setOrganizationId($userOrgId)
    //         ->checkEventsGlobally($isSuperUser);

    //     foreach ($activitiesToCheck as $activity) {
    //         $startTime = $activity->jam_mulai ?: '00:00:00';
    //         $endTime = $activity->jam_selesai ?: '23:59:59';

    //         // Update the checker for the current activity
    //         $checker->setKategoriBakuId($activity->kategori)
    //             ->ignoreRecordId($activity->id)
    //             ->setActivities([
    //                 [
    //                     'tanggal_mulai_kegiatan' => "{$activity->tanggal_mulai} {$startTime}",
    //                     'tanggal_selesai_kegiatan' => "{$activity->tanggal_selesai} {$endTime}",
    //                 ],
    //             ]);

    //         // Only pull the two types of conflicts
    //         $conflicts = $checker->checkOnly(['foundations', 'other_activities']);

    //         // Check Foundations
    //         if ($conflicts['foundations']->isNotEmpty()) {
    //             $conflictedActivityIds[] = $activity->id;

    //             foreach ($conflicts['foundations'] as $f) {
    //                 $conflictedFoundationIds[] = $f->id;
    //             }

    //             // Skip checking against other activities if foundation is already hit
    //             continue;
    //         }

    //         // Check Activity vs Activity
    //         if ($conflicts['other_activities']->isNotEmpty()) {
    //             $conflictedActivityIds[] = $activity->id;
    //         }
    //     }

    //     // --- CALCULATE TOTAL ---
    //     $totalCount = count(array_unique($conflictedActivityIds)) +
    //         count(array_unique($conflictedFoundationIds));

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Conflicted entities count retrieved successfully',
    //         'data' => [
    //             'year' => $request->year ?? 'all',
    //             'total_conflicts' => $totalCount,
    //             'breakdown' => [
    //                 'activities' => count(array_unique($conflictedActivityIds)),
    //                 'foundation_days' => count(array_unique($conflictedFoundationIds)),
    //             ],
    //         ],
    //     ], 200);
    // }

    public function getHolidays()
    {
        $holidays = PenjadwalanHariLibur::orderBy('start_date', 'asc')->get();

        $mapped = $holidays->map(function ($holiday) {
            return [
                'id' => (string) $holiday->id,
                'name' => $holiday->name,
                'startDate' => $holiday->start_date,
                'endDate' => $holiday->end_date,
                'description' => $holiday->description,
            ];
        });

        return response()->json(
            [
                'success' => true,
                'message' => 'Get holidays successfully',
                'data' => $mapped,
            ],
            200,
        );
    }

    public function getFoundationDays()
    {
        $foundationDays = PenjadwalanHariPondasi::orderBy(
            'start_date',
            'asc',
        )->get();

        $mapped = $foundationDays->map(function ($item) {
            return [
                'id' => (string) $item->id,
                'name' => $item->name,
                'startDate' => $item->start_date,
                'endDate' => $item->end_date,
                'description' => $item->description,
            ];
        });

        return response()->json(
            [
                'success' => true,
                'message' => 'Get foundation days successfully',
                'data' => $mapped,
            ],
            200,
        );
    }

    public function getUnits()
    {
        $units = Organization::yangPerluDitampilkan()->get();

        $mapped = $units->map(function ($unit) {
            return [
                'id' => $unit->id,
                'name' => $unit->nama_organization,
            ];
        });

        return response()->json(
            [
                'success' => true,
                'message' => 'Get units successfully',
                'data' => $mapped,
            ],
            200,
        );
    }

    public function getStatusApprovals()
    {
        $statuses = StatusApproval::cases();

        $mapped = collect($statuses)->map(function ($status) {
            return [
                'id' => $status->value,
                'name' => $status->getLabel(),
               
            ];
        });

        return response()->json(
            [
                'success' => true,
                'message' => 'Get status approvals successfully',
                'data' => $mapped,
            ],
            200,
        );
    }

    public function getStatusWarnaKegiatan()
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
        $cacheKey = "penjadwalan_global:status_warna:{$cacheVersion}";

        $statuses = \App\Utils\Cache\CacheStd::remember($cacheKey, function () {
            return \App\Models\StatusWarnaKegiatan::all();
        });

        return response()->json(
            [
                'success' => true,
                'message' => 'Get status warna kegiatan successfully',
                'data' => $statuses,
            ],
            200,
        );
    }
}
