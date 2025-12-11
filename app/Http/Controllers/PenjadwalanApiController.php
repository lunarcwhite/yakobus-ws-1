<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PenjadwalanApiController extends Controller
{
    /**
     * Login API
     * POST /api/login
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->getRoleNames()->first() ?? 'User',
                'unit' => $user->organization ? $user->organization->nama_organization : null,
                'level' => $user->level,
            ],
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ], 200);
    }

    public function getCurrentUser(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Get current user successfully',
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->getRoleNames()->first() ?? 'User',
                'unit' => $user->organization ? $user->organization->nama_organization : null,
                'level' => $user->level,
            ],
        ], 200);
    }

    public function getCategories()
    {
        $categories = PenjadwalanKategori::orderBy('priority', 'asc')->get();

        return response()->json([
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
        ], 200);
    }

    public function getActivities(Request $request)
    {
        $query = PenjadwalanAktivitas::with([
            'kategori',
            'unit',
            'organisasi',
            'programKerja',
        ]);

        // Filter by category if provided
        if ($request->has('kategori') && $request->kategori) {
            $query->where('kategori', $request->kategori);
        }

        // Filter by date range if provided
        if ($request->has('start_date')) {
            $query->where('tanggal_mulai', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('tanggal_selesai', '<=', $request->end_date);
        }

        $activities = $query->orderBy('tanggal_mulai', 'desc')->get();

        $mapped = $activities->map(function ($activity) {

            $approvals = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
                ->with('unit')
                ->get()
                ->keyBy(function ($approval) {
                    return $approval->unit ? $approval->unit->nama_organization : 'Unknown';
                })
                ->map(function ($approval) {
                    return $approval->status;
                });

            $units = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
                ->with('unit')
                ->get()
                ->pluck('unit.nama_organization')
                ->filter()
                ->values();

            return [
                'id' => (string) $activity->id,
                'nama' => $activity->nama,
                'kategori' => $activity->kategori,
                'kategoriName' => $activity->kategori_relation ? $activity->kategori_relation->name : null,
                'tanggalMulai' => $activity->tanggal_mulai,
                'tanggalSelesai' => $activity->tanggal_selesai,
                'jamMulai' => $activity->jam_mulai,
                'jamSelesai' => $activity->jam_selesai,
                'createdBy' => $activity->unit ? $activity->unit->nama_organization : null,
                'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,
                'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
                'units' => $units->isEmpty() ? [] : $units->toArray(),
                'programKerja' => $activity->id_program_kerja ? [
                    'id' => $activity->programKerja->id,
                    'nama' => $activity->programKerja->nama_program_kerja,
                    'kode' => $activity->programKerja->kode_program_kerja,
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Get activities successfully',
            'data' => $mapped,
        ], 200);
    }

    // public function getConflictedCount(Request $request)
    // {
    //     $user = auth()->user();

    //     // 1. Check if user is Super Admin or PLH
    //     // Assuming you are using Spatie permission, otherwise use $user->level == '...'
    //     $isSuperUser = $user->hasRole(['SUPER_ADMIN', 'PLH']);
    //     $userOrgId = $user->id_organization;

    //     // 2. Base Query: Get Activities to check
    //     $query = PenjadwalanAktivitas::query()
    //         ->whereIn('kategori', ['cat-1', 'cat-2', 'cat-3']);

    //     // LOGIC CHANGE: Only filter by ownership if NOT a super user
    //     if (! $isSuperUser) {
    //         $query->where(function ($q) use ($userOrgId) {
    //             $q->where('created_by', $userOrgId)
    //                 ->orWhereHas('approvals', fn ($sub) => $sub->where('unit_id', $userOrgId)->where('status', 'approved'));
    //         });
    //     }

    //     // --- YEAR FILTER ---
    //     if ($request->has('year') && $request->year) {
    //         $query->where(function ($q) use ($request) {
    //             $q->whereYear('tanggal_mulai', $request->year)
    //                 ->orWhereYear('tanggal_selesai', $request->year);
    //         });
    //     }

    //     // Standard Filters
    //     if ($request->has('kategori') && $request->kategori) {
    //         $query->where('kategori', $request->kategori);
    //     }
    //     if ($request->has('start_date')) {
    //         $query->where('tanggal_mulai', '>=', $request->start_date);
    //     }
    //     if ($request->has('end_date')) {
    //         $query->where('tanggal_selesai', '<=', $request->end_date);
    //     }

    //     $activitiesToCheck = $query->get();
    //     $conflictCount = 0;

    //     // 3. Loop through and check for conflicts
    //     foreach ($activitiesToCheck as $activity) {

    //         // Prepare comparison values
    //         $startTime = $activity->jam_mulai ?: '00:00:00';
    //         $endTime = $activity->jam_selesai ?: '23:59:59';

    //         $currentStart = $activity->tanggal_mulai.' '.$startTime;
    //         $currentEnd = $activity->tanggal_selesai.' '.$endTime;

    //         $conflictQuery = PenjadwalanAktivitas::query()
    //             ->where('id', '!=', $activity->id) // Don't check against itself
    //             ->whereIn('kategori', ['cat-1', 'cat-2', 'cat-3']); // Conflict usually only cares about these 2 categories

    //         // LOGIC CHANGE: Only restrict conflict check to "My Circle" if NOT super user
    //         // If Admin, it checks against EVERY activity in the DB
    //         if (! $isSuperUser) {
    //             $conflictQuery->where(function ($q) use ($userOrgId) {
    //                 $q->where('created_by', $userOrgId)
    //                     ->orWhereHas('approvals', fn ($sub) => $sub->where('unit_id', $userOrgId)->where('status', 'approved'));
    //             });
    //         }

    //         // Exact TIMESTAMP Logic
    //         $hasConflict = $conflictQuery->where(function ($q) use ($currentStart, $currentEnd) {
    //             $q->whereRaw('TIMESTAMP(tanggal_mulai, IFNULL(jam_mulai, "00:00:00")) < ?', [$currentEnd])
    //                 ->whereRaw('TIMESTAMP(tanggal_selesai, IFNULL(jam_selesai, "23:59:59")) > ?', [$currentStart]);
    //         })
    //             ->exists();

    //         if ($hasConflict) {
    //             $conflictCount++;
    //         }
    //     }

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Conflicted activities count retrieved successfully',
    //         'data' => [
    //             'year' => $request->year ?? 'all',
    //             'total_conflicts' => $conflictCount,
    //         ],
    //     ], 200);
    // }

    public function getConflictedCount(Request $request)
    {
        $user = auth()->user();
        $isSuperUser = $user->hasRole(['SUPER_ADMIN', 'PLH']);
        $userOrgId = $user->id_organization;

        // --- PREPARE QUERY (Same as before) ---
        $query = PenjadwalanAktivitas::query()
            ->whereIn('kategori', ['cat-1', 'cat-2', 'cat-3']);

        if (! $isSuperUser) {
            $query->where(function ($q) use ($userOrgId) {
                $q->where('created_by', $userOrgId)
                    ->orWhereHas('approvals', fn ($sub) => $sub->where('unit_id', $userOrgId)->where('status', 'approved'));
            });
        }

        // Apply Filters...
        if ($request->has('year') && $request->year) {
            $query->where(function ($q) use ($request) {
                $q->whereYear('tanggal_mulai', $request->year)
                    ->orWhereYear('tanggal_selesai', $request->year);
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
                    $q->where('created_by', $userOrgId)
                        ->orWhereHas('approvals', fn ($sub) => $sub->where('unit_id', $userOrgId)->where('status', 'approved'));
                });
            }

            $hasActivityConflict = $conflictQuery->where(function ($q) use ($currentStart, $currentEnd) {
                $q->whereRaw('TIMESTAMP(tanggal_mulai, IFNULL(jam_mulai, "00:00:00")) < ?', [$currentEnd])
                    ->whereRaw('TIMESTAMP(tanggal_selesai, IFNULL(jam_selesai, "23:59:59")) > ?', [$currentStart]);
            })
                ->exists();

            if ($hasActivityConflict) {
                $conflictedActivityIds[] = $activity->id;
            }
        }

        // --- CALCULATE TOTAL ---
        // Unique Activities + Unique Foundation Days
        $totalCount = count(array_unique($conflictedActivityIds)) + count(array_unique($conflictedFoundationIds));

        return response()->json([
            'success' => true,
            'message' => 'Conflicted entities count retrieved successfully',
            'data' => [
                'year' => $request->year ?? 'all',
                'total_conflicts' => $totalCount,
                // Optional: You can now even return breakdown if needed
                'breakdown' => [
                    'activities' => count(array_unique($conflictedActivityIds)),
                    'foundation_days' => count(array_unique($conflictedFoundationIds)),
                ],
            ],
        ], 200);
    }

    public function getActivity($id)
    {
        $activity = PenjadwalanAktivitas::with([
            'kategori',
            'unit',
            'organisasi',
            'programKerja',
        ])->findOrFail($id);

        // Get approvals
        $approvals = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
            ->with('unit')
            ->get()
            ->keyBy(function ($approval) {
                return $approval->unit ? $approval->unit->nama_organization : 'Unknown';
            })
            ->map(function ($approval) {
                return $approval->status;
            });

        // Get units
        $units = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
            ->with('unit')
            ->get()
            ->pluck('unit.nama_organization')
            ->filter()
            ->values();

        $mapped = [
            'id' => (string) $activity->id,
            'nama' => $activity->nama,
            'kategori' => $activity->kategori,
            'kategoriName' => $activity->kategori_relation ? $activity->kategori_relation->name : null,
            'tanggalMulai' => $activity->tanggal_mulai,
            'tanggalSelesai' => $activity->tanggal_selesai,
            'jamMulai' => $activity->jam_mulai,
            'jamSelesai' => $activity->jam_selesai,
            'createdBy' => $activity->unit ? $activity->unit->nama_organization : null,
            'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,
            'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
            'units' => $units->isEmpty() ? [] : $units->toArray(),
            'programKerja' => $activity->id_program_kerja ? [
                'id' => $activity->programKerja->id,
                'nama' => $activity->programKerja->nama_program_kerja,
                'kode' => $activity->programKerja->kode_program_kerja,
                'latar_belakang' => $activity->programKerja->latar_belakang_kebutuhan_isu,
                'tanggal_mulai' => $activity->programKerja->tanggal_mulai_rentang_program,
                'tanggal_selesai' => $activity->programKerja->tanggal_selesai_rentang_program,
            ] : null,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Get activity successfully',
            'data' => $mapped,
        ], 200);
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

        return response()->json([
            'success' => true,
            'message' => 'Get holidays successfully',
            'data' => $mapped,
        ], 200);
    }

    public function getFoundationDays()
    {
        $foundationDays = PenjadwalanHariPondasi::orderBy('start_date', 'asc')->get();

        $mapped = $foundationDays->map(function ($item) {
            return [
                'id' => (string) $item->id,
                'name' => $item->name,
                'startDate' => $item->start_date,
                'endDate' => $item->end_date,
                'description' => $item->description,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Get foundation days successfully',
            'data' => $mapped,
        ], 200);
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

        return response()->json([
            'success' => true,
            'message' => 'Get units successfully',
            'data' => $mapped,
        ], 200);
    }

    public function getActivitiesByUnit($unitName)
    {
        $unit = Organization::where('nama_organization', $unitName)->firstOrFail();

        $activities = PenjadwalanAktivitas::with([
            'kategori',
            'unit',
            'organisasi',
        ])
            ->where('created_by', $unit->id)
            ->orWhereHas('organisasi', function ($query) use ($unit) {
                $query->where('id_organization', $unit->id);
            })
            ->orderBy('tanggal_mulai', 'desc')
            ->get();

        $mapped = $activities->map(function ($activity) {
            $approvals = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
                ->with('unit')
                ->get()
                ->keyBy(function ($approval) {
                    return $approval->unit ? $approval->unit->nama_organization : 'Unknown';
                })
                ->map(function ($approval) {
                    return $approval->status;
                });

            $units = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
                ->with('unit')
                ->get()
                ->pluck('unit.nama_organization')
                ->filter()
                ->values();

            return [
                'id' => (string) $activity->id,
                'nama' => $activity->nama,
                'kategori' => $activity->kategori,
                'tanggalMulai' => $activity->tanggal_mulai,
                'tanggalSelesai' => $activity->tanggal_selesai,
                'jamMulai' => $activity->jam_mulai,
                'jamSelesai' => $activity->jam_selesai,
                'createdBy' => $activity->unit ? $activity->unit->nama_organization : null,
                'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,
                'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
                'units' => $units->isEmpty() ? [] : $units->toArray(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Get activities by unit successfully',
            'data' => $mapped,
        ], 200);
    }

    public function approveActivity(Request $request, $id)
    {

        $user = $request->user();

        $request->validate([
            'status' => 'nullable|in:approved,rejected,pending',
        ]);

        if (! $user->id_organization) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. You are not part of a Unit (Organization).',
            ], 403);
        }

        $activity = PenjadwalanAktivitas::find($id);
        if (! $activity) {
            return response()->json([
                'success' => false,
                'message' => 'Activity not found.',
            ], 404);
        }

        $approval = PenjadwalanAktivitasApproval::where('activity_id', $id)
            ->where('unit_id', $user->id_organization)
            ->first();

        if (! $approval) {
            return response()->json([
                'success' => false,
                'message' => 'Your unit is not assigned to approve this activity.',
            ], 403);
        }

        $statusToSet = $request->input('status', 'approved'); // Default to 'approved'

        // check if status is not either approved, rejected, or pending
        if (! in_array($statusToSet, ['approved', 'rejected', 'pending'])) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status.',
            ], 400);
        }

        $approval->update([
            'status' => $statusToSet,
        ]);

        if ($statusToSet == 'approved') {
            // If approved, ADD to PenjadwalanAktivitasUnit (Syncing)
            // firstOrCreate prevents duplicates
            PenjadwalanAktivitasUnit::firstOrCreate([
                'activity_id' => $id,
                'unit_id' => $user->id_organization,
            ]);
        } else {
            // If rejected or pending, REMOVE from PenjadwalanAktivitasUnit
            // This keeps the table clean if they change their mind
            PenjadwalanAktivitasUnit::where('activity_id', $id)
                ->where('unit_id', $user->id_organization)
                ->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Activity '.$statusToSet.' successfully by '.$user->organization->nama_organization,
            'data' => [
                'activity_id' => $id,
                'unit' => $user->organization->nama_organization,
                'status' => $statusToSet,
                'updated_at' => $approval->updated_at,
            ],
        ], 200);
    }
}
