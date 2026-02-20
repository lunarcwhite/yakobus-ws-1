<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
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
                    'unit' => $user->organization
                        ? $user->organization->nama_organization
                        : null,
                    'organization' => $user->organization,
                    'level' => $user->level,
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
                'message' => 'Failed to retrieve kelas: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    // TODO: FIX THIS
    public function getConflictedCount(Request $request)
    {
        $user = Auth::user();
        $isSuperUser = $user->hasRole(['SUPER_ADMIN', 'PLH']);
        $userOrgId = $user->id_organization;

        // --- PREPARE QUERY (Same as before) ---
        $query = PenjadwalanAktivitas::query()->whereIn('kategori', [
            'cat-1',
            'cat-2',
            'cat-3',
        ]);

        if (! $isSuperUser) {
            $query->where(function ($q) use ($userOrgId) {
                $q->where('created_by', $userOrgId)->orWhereHas(
                    'approvals',
                    fn ($sub) => $sub
                        ->where('unit_id', $userOrgId)
                        ->where('status', 'approved'),
                );
            });
        }

        // Apply Filters...
        if ($request->has('year') && $request->year) {
            $query->where(function ($q) use ($request) {
                $q->whereYear('tanggal_mulai', $request->year)->orWhereYear(
                    'tanggal_selesai',
                    $request->year,
                );
            });
        }
        if ($request->has('kategori') && $request->kategori) {
            $query->where('kategori', $request->kategori);
        }
        if ($request->has('start_date')) {
            $query->where('tanggal_mulai', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('tanggal_selesai', '<=', $request->end_date);
        }

        $activitiesToCheck = $query->get();

        $conflictedActivityIds = [];
        $conflictedFoundationIds = [];

        foreach ($activitiesToCheck as $activity) {
            // 1. Check Foundation Days (Date Overlap Only)
            $foundationsHit = PenjadwalanHariPondasi::query()
                ->select('id')
                ->where('start_date', '<=', $activity->tanggal_selesai)
                ->where('end_date', '>=', $activity->tanggal_mulai)
                ->get();

            if ($foundationsHit->isNotEmpty()) {
                // Mark THIS Activity as conflicted
                $conflictedActivityIds[] = $activity->id;

                // Mark the FOUNDATIONS as conflicted
                foreach ($foundationsHit as $f) {
                    $conflictedFoundationIds[] = $f->id;
                }

                // Optimization: If this activity is already known to be dirty (hit a foundation),
                // we don't need to check if it hits other activities to know it's dirty.
                // The other activities will be caught when the loop reaches them.
                continue;
            }

            // 2. Check Activity vs Activity (Time Sensitive)
            $startTime = $activity->jam_mulai ?: '00:00:00';
            $endTime = $activity->jam_selesai ?: '23:59:59';
            $currentStart = $activity->tanggal_mulai.' '.$startTime;
            $currentEnd = $activity->tanggal_selesai.' '.$endTime;

            $conflictQuery = PenjadwalanAktivitas::query()
                ->where('id', '!=', $activity->id)
                ->whereIn('kategori', ['cat-1', 'cat-2', 'cat-3']);

            if (! $isSuperUser) {
                $conflictQuery->where(function ($q) use ($userOrgId) {
                    $q->where('created_by', $userOrgId)->orWhereHas(
                        'approvals',
                        fn ($sub) => $sub
                            ->where('unit_id', $userOrgId)
                            ->where('status', 'approved'),
                    );
                });
            }

            $hasActivityConflict = $conflictQuery
                ->where(function ($q) use ($currentStart, $currentEnd) {
                    $q->whereRaw(
                        'TIMESTAMP(tanggal_mulai, IFNULL(jam_mulai, "00:00:00")) < ?',
                        [$currentEnd],
                    )->whereRaw(
                        'TIMESTAMP(tanggal_selesai, IFNULL(jam_selesai, "23:59:59")) > ?',
                        [$currentStart],
                    );
                })
                ->exists();

            if ($hasActivityConflict) {
                $conflictedActivityIds[] = $activity->id;
            }
        }

        // --- CALCULATE TOTAL ---
        // Unique Activities + Unique Foundation Days
        $totalCount =
            count(array_unique($conflictedActivityIds)) +
            count(array_unique($conflictedFoundationIds));

        return response()->json(
            [
                'success' => true,
                'message' => 'Conflicted entities count retrieved successfully',
                'data' => [
                    'year' => $request->year ?? 'all',
                    'total_conflicts' => $totalCount,
                    // Optional: You can now even return breakdown if needed
                    'breakdown' => [
                        'activities' => count(
                            array_unique($conflictedActivityIds),
                        ),
                        'foundation_days' => count(
                            array_unique($conflictedFoundationIds),
                        ),
                    ],
                ],
            ],
            200,
        );
    }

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
        $units = Organization::all();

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
}
