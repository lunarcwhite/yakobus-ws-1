<?php

namespace App\Http\Controllers;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
use App\Models\PenjadwalanKelas;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Carbon\Carbon;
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

        return response()->json(
            [
                'success' => true,
                'message' => 'Login successful',
                'token' => $token,
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->name,
                    'role' => $user->getRoleNames()->first() ?? 'User',
                    'unit' => $user->organization
                        ? $user->organization->nama_organization
                        : null,
                    'level' => $user->level,
                ],
            ],
            200,
        );
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(
            [
                'success' => true,
                'message' => 'Logged out successfully',
            ],
            200,
        );
    }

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

    // TODO: BUAT MODEL GET PROGRAM KERJA (TANGGAL KEGIATAN), PEMBELAJARAN KELAS
    public function getActivities(Request $request)
    {
        $query = PenjadwalanAktivitas::with([
            'kategori',
            'unit',
            'organisasi',
            'tanggalPelaksanaanKegiatan',
            'sasaranPesertaEvent',
            'biWeeklyDatesEvent',
        ]);

        // 1. Filter Kategori
        if ($request->has('kategori') && $request->kategori) {
            $query->where('kategori', $request->kategori);
        }

        // 2. Filter Date Range (Overlapping Logic)
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->where(function ($q) use ($request) {
                $q->where('tanggal_mulai', '<=', $request->end_date)->where(
                    'tanggal_selesai',
                    '>=',
                    $request->start_date,
                );
            });
        } elseif ($request->has('start_date')) {
            $query->where('tanggal_selesai', '>=', $request->start_date);
        } elseif ($request->has('end_date')) {
            $query->where('tanggal_mulai', '<=', $request->end_date);
        }

        $activities = $query->orderBy('tanggal_mulai', 'desc')->get();

        // 3. FLATMAP: Expands 1 DB row into Multiple JSON Objects
        $mapped = $activities->flatMap(function ($activity) use ($request) {
            // --- A. Setup Dates & Config ---
            $startDate = Carbon::parse($activity->tanggal_mulai);
            $endDate = Carbon::parse($activity->tanggal_selesai);
            // $includeWeekend = $activity->pelaksanaan_termasuk_hari_weekend;
            $includeWeekend = false;

            // Request Filter Window
            // Default to the activity's full range if no filter is provided
            $reqStart = $request->start_date
                ? Carbon::parse($request->start_date)->startOfDay()
                : $startDate->copy();
            $reqEnd = $request->end_date
                ? Carbon::parse($request->end_date)->endOfDay()
                : $endDate->copy();

            // Calculate Intersection (The Loop Range)
            $loopStart = $startDate->copy()->max($reqStart);
            $loopEnd = $endDate->copy()->min($reqEnd);

            // Safety: If the valid range is invalid (Start > End), return empty
            if ($loopStart->gt($loopEnd)) {
                return [];
            }

            $datesToProcess = [];
            $freq = $activity->frekuensi;

            // --- B. Generate Occurrences ---

            // CASE: Sekali (0)
            if ($freq === StatusFrekuensi::Sekali) {
                // Check if single date is strictly within the requested window
                if ($startDate->betweenIncluded($reqStart, $reqEnd)) {
                    // Check weekend rule
                    if ($includeWeekend || ! $startDate->isWeekend()) {
                        $datesToProcess[] = $startDate->copy();
                    }
                }
            }

            // CASE: Bi-Weekly (4)
            elseif ($freq === StatusFrekuensi::BiWeekly) {
                $biWeeklyConfig = $activity->biWeeklyDatesEvent;

                if ($biWeeklyConfig) {
                    // Convert stored days to Integers (e.g., Senin -> 1)
                    $targetDays = [
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari1),
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari2),
                    ];

                    $curr = $loopStart->copy();

                    while ($curr->lte($loopEnd)) {
                        // 1. Check Weekend Rule First
                        if ($curr->isWeekend() && ! $includeWeekend) {
                            $curr->addDay();

                            continue; // Skip
                        }

                        // 2. Check Day Match
                        if (in_array($curr->dayOfWeek, $targetDays)) {
                            $datesToProcess[] = $curr->copy();
                        }

                        $curr->addDay();
                    }
                }
            }

            // CASE: Harian (1)
            elseif ($freq === StatusFrekuensi::Harian) {
                $curr = $loopStart->copy();

                while ($curr->lte($loopEnd)) {
                    // 1. Check Weekend Rule
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addDay();

                        continue; // Skip Saturday/Sunday
                    }

                    $datesToProcess[] = $curr->copy();
                    $curr->addDay();
                }
            }

            // CASE: Mingguan (2)
            elseif ($freq === StatusFrekuensi::Mingguan) {
                $curr = $startDate->copy();

                // Align start date
                if ($curr->lt($loopStart)) {
                    $weeksDiff = $curr->diffInWeeks($loopStart);
                    $curr->addWeeks($weeksDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addWeek();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    // Check Weekend Rule (Rare, but if the Weekly day is Sunday)
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addWeek();

                        continue;
                    }

                    $datesToProcess[] = $curr->copy();
                    $curr->addWeek();
                }
            }

            // CASE: Bulanan (3)
            elseif ($freq === StatusFrekuensi::Bulanan) {
                $curr = $startDate->copy();

                // Align start date
                if ($curr->lt($loopStart)) {
                    $monthsDiff = $curr->diffInMonths($loopStart);
                    $curr->addMonths($monthsDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addMonth();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    // Check Weekend Rule (If that specific date falls on weekend)
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addMonth();

                        continue;
                    }

                    $datesToProcess[] = $curr->copy();
                    $curr->addMonth();
                }
            }

            // --- C. Format Output ---

            // Pre-fetch relations (Cached for performance)
            $approvals = PenjadwalanAktivitasApproval::where(
                'activity_id',
                $activity->id,
            )
                ->with('unit')
                ->get()
                ->keyBy(
                    fn ($a) => optional($a->unit)->nama_organization ??
                        'Unknown',
                )
                ->map(fn ($a) => $a->status);

            $units = PenjadwalanAktivitasApproval::where(
                'activity_id',
                $activity->id,
            )
                ->with('unit')
                ->get()
                ->pluck('unit.nama_organization')
                ->filter()
                ->values();

            return collect($datesToProcess)->map(function ($date) use (
                $activity,
                $approvals,
                $units,
            ) {
                return [
                    'id' => (string) $activity->id,
                    'unique_id' => $activity->id.'_'.$date->format('Ymd'),
                    'nama' => $activity->nama,
                    'kategori' => $activity->kategori,
                    'kategoriName' => optional($activity->kategori_relation)
                        ->name,
                    'tanggalMulai' => $date->format('Y-m-d'),
                    'tanggalSelesai' => $date->format('Y-m-d'),
                    'jamMulai' => $activity->jam_mulai,
                    'jamSelesai' => $activity->jam_selesai,
                    'createdBy' => optional($activity->unit)->nama_organization,
                    'createdAt' => $activity->created_at
                        ? $activity->created_at->toIso8601String()
                        : null,
                    'hari' => Hari::fromCarbon($date)->value,
                    'approvals' => $approvals->isEmpty()
                        ? (object) []
                        : $approvals,
                    'units' => $units,
                ];
            });
        });

        return response()->json(
            [
                'success' => true,
                'message' => 'Get activities successfully',
                'data' => $mapped->values(),
            ],
            200,
        );
    }

    public function getActivitiesByUnit(Request $request, $unitName)
    {
        // 1. Get the Unit ID
        $unit = Organization::where(
            'nama_organization',
            $unitName,
        )->firstOrFail();

        // 2. Build Query
        $query = PenjadwalanAktivitas::with([
            'kategori',
            'unit',
            'organisasi',
            'biWeeklyDatesEvent', // Needed for BiWeekly logic
            'programKerja', // Optional: if you want program info
        ]);

        // 3. Filter by Unit (Grouped properly)
        // We group this so the OR condition doesn't override the Date filters later
        $query->where(function ($q) use ($unit) {
            $q->where('created_by', $unit->id)->orWhereHas(
                'organisasi',
                function ($subQ) use ($unit) {
                    $subQ->where('id_organization', $unit->id);
                },
            );
        });

        // 4. Filter Date Range (Overlapping Logic)
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->where(function ($q) use ($request) {
                $q->where('tanggal_mulai', '<=', $request->end_date)->where(
                    'tanggal_selesai',
                    '>=',
                    $request->start_date,
                );
            });
        } elseif ($request->has('start_date')) {
            $query->where('tanggal_selesai', '>=', $request->start_date);
        } elseif ($request->has('end_date')) {
            $query->where('tanggal_mulai', '<=', $request->end_date);
        }

        $activities = $query->orderBy('tanggal_mulai', 'desc')->get();

        // 5. Expand Recurring Events (Same logic as getActivities)
        $mapped = $activities->flatMap(function ($activity) use ($request) {
            // --- Setup ---
            $startDate = Carbon::parse($activity->tanggal_mulai);
            $endDate = Carbon::parse($activity->tanggal_selesai);
            $includeWeekend =
                (bool) $activity->pelaksanaan_termasuk_hari_weekend;

            // Filter Window
            $reqStart = $request->start_date
                ? Carbon::parse($request->start_date)->startOfDay()
                : $startDate->copy();
            $reqEnd = $request->end_date
                ? Carbon::parse($request->end_date)->endOfDay()
                : $endDate->copy();

            // Loop Boundaries
            $loopStart = $startDate->copy()->max($reqStart);
            $loopEnd = $endDate->copy()->min($reqEnd);

            if ($loopStart->gt($loopEnd)) {
                return [];
            }

            $datesToProcess = [];
            $freq = $activity->frekuensi;

            // --- Loop Logic ---

            // CASE: Sekali (0)
            if ($freq === StatusFrekuensi::Sekali) {
                if ($startDate->betweenIncluded($reqStart, $reqEnd)) {
                    if ($includeWeekend || ! $startDate->isWeekend()) {
                        $datesToProcess[] = $startDate->copy();
                    }
                }
            }

            // CASE: Bi-Weekly (4)
            elseif ($freq === StatusFrekuensi::BiWeekly) {
                $biWeeklyConfig = $activity->biWeeklyDatesEvent;
                if ($biWeeklyConfig) {
                    $targetDays = [
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari1),
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari2),
                    ];

                    $curr = $loopStart->copy();
                    while ($curr->lte($loopEnd)) {
                        if ($curr->isWeekend() && ! $includeWeekend) {
                            $curr->addDay();

                            continue;
                        }
                        if (in_array($curr->dayOfWeek, $targetDays)) {
                            $datesToProcess[] = $curr->copy();
                        }
                        $curr->addDay();
                    }
                }
            }

            // CASE: Harian (1)
            elseif ($freq === StatusFrekuensi::Harian) {
                $curr = $loopStart->copy();
                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addDay();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addDay();
                }
            }

            // CASE: Mingguan (2)
            elseif ($freq === StatusFrekuensi::Mingguan) {
                $curr = $startDate->copy();
                // Fast forward
                if ($curr->lt($loopStart)) {
                    $weeksDiff = $curr->diffInWeeks($loopStart);
                    $curr->addWeeks($weeksDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addWeek();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addWeek();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addWeek();
                }
            }

            // CASE: Bulanan (3)
            elseif ($freq === StatusFrekuensi::Bulanan) {
                $curr = $startDate->copy();
                // Fast forward
                if ($curr->lt($loopStart)) {
                    $monthsDiff = $curr->diffInMonths($loopStart);
                    $curr->addMonths($monthsDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addMonth();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addMonth();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addMonth();
                }
            }

            // --- Formatting ---
            // Optimization: Pre-fetch approvals for this specific activity ID
            $approvals = PenjadwalanAktivitasApproval::where(
                'activity_id',
                $activity->id,
            )
                ->with('unit')
                ->get()
                ->keyBy(
                    fn ($a) => optional($a->unit)->nama_organization ??
                        'Unknown',
                )
                ->map(fn ($a) => $a->status);

            $units = PenjadwalanAktivitasApproval::where(
                'activity_id',
                $activity->id,
            )
                ->with('unit')
                ->get()
                ->pluck('unit.nama_organization')
                ->filter()
                ->values();

            return collect($datesToProcess)->map(function ($date) use (
                $activity,
                $approvals,
                $units,
            ) {
                return [
                    'id' => (string) $activity->id,
                    'unique_id' => $activity->id.'_'.$date->format('Ymd'),
                    'nama' => $activity->nama,
                    'kategori' => $activity->kategori,

                    // Using Calculated Date
                    'tanggalMulai' => $date->format('Y-m-d'),
                    'tanggalSelesai' => $date->format('Y-m-d'),

                    'jamMulai' => $activity->jam_mulai,
                    'jamSelesai' => $activity->jam_selesai,
                    'createdBy' => optional($activity->unit)->nama_organization,
                    'createdAt' => $activity->created_at
                        ? $activity->created_at->toIso8601String()
                        : null,
                    'hari' => Hari::fromCarbon($date)->value,
                    'approvals' => $approvals->isEmpty()
                        ? (object) []
                        : $approvals,
                    'units' => $units->isEmpty() ? [] : $units->toArray(),
                ];
            });
        });

        return response()->json(
            [
                'success' => true,
                'message' => 'Get activities by unit successfully',
                'data' => $mapped->values(),
            ],
            200,
        );
    }

    public function getProject(Request $request)
    {

        $query = TanggalPelaksanaanKegiatan::with([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'biWeeklyDates',
            'sasaranPeserta',
        ]);

        if ($request->has('kategori') && $request->kategori) {
            $query->whereHas('programKerja.kategoriOutcome', function ($q) use ($request) {
                $q->where('id_pj_categories', $request->kategori);
            });
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->where(function ($q) use ($request) {
                $q->where('tanggal_mulai_kegiatan', '<=', $request->end_date)
                    ->where('tanggal_selesai_kegiatan', '>=', $request->start_date);
            });
        } elseif ($request->has('start_date')) {
            $query->where('tanggal_selesai_kegiatan', '>=', $request->start_date);
        } elseif ($request->has('end_date')) {
            $query->where('tanggal_mulai_kegiatan', '<=', $request->end_date);
        }

        $activities = $query->orderBy('tanggal_mulai_kegiatan', 'desc')->get();

        // 4. Expand Activities
        $mapped = $activities->flatMap(function ($activity) use ($request) {

            // --- Setup Dates & Config ---
            $startDate = Carbon::parse($activity->tanggal_mulai_kegiatan);
            $endDate = Carbon::parse($activity->tanggal_selesai_kegiatan);
            $includeWeekend = (bool) $activity->pelaksanaan_termasuk_hari_weekend;

            // Request Filter Window
            $reqStart = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : $startDate->copy();
            $reqEnd = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : $endDate->copy();

            // Loop Boundaries
            $loopStart = $startDate->copy()->max($reqStart);
            $loopEnd = $endDate->copy()->min($reqEnd);

            if ($loopStart->gt($loopEnd)) {
                return [];
            }

            $datesToProcess = [];

            // Extract Enum Value (because of the $casts array in model)
            $freq = $activity->frekuensi;

            // --- Generate Occurrences ---

            // CASE: Sekali (0)
            if ($freq === StatusFrekuensi::Sekali) {
                if ($startDate->betweenIncluded($reqStart, $reqEnd)) {
                    if ($includeWeekend || ! $startDate->isWeekend()) {
                        $datesToProcess[] = $startDate->copy();
                    }
                }
            }

            // CASE: Bi-Weekly (4)
            elseif ($freq === StatusFrekuensi::BiWeekly) {
                $biWeeklyConfig = $activity->biWeeklyDates; // Changed relation name

                if ($biWeeklyConfig) {
                    $targetDays = [
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari1),
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari2),
                    ];

                    $curr = $loopStart->copy();

                    while ($curr->lte($loopEnd)) {
                        if ($curr->isWeekend() && ! $includeWeekend) {
                            $curr->addDay();

                            continue;
                        }
                        if (in_array($curr->dayOfWeek, $targetDays)) {
                            $datesToProcess[] = $curr->copy();
                        }
                        $curr->addDay();
                    }
                }
            }

            // CASE: Harian (1)
            elseif ($freq === StatusFrekuensi::Harian) {
                $curr = $loopStart->copy();

                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addDay();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addDay();
                }
            }

            // CASE: Mingguan (2)
            elseif ($freq === StatusFrekuensi::Mingguan) {
                $curr = $startDate->copy();

                if ($curr->lt($loopStart)) {
                    $weeksDiff = $curr->diffInWeeks($loopStart);
                    $curr->addWeeks($weeksDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addWeek();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addWeek();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addWeek();
                }
            }

            // CASE: Bulanan (3)
            elseif ($freq === StatusFrekuensi::Bulanan) {
                $curr = $startDate->copy();

                if ($curr->lt($loopStart)) {
                    $monthsDiff = $curr->diffInMonths($loopStart);
                    $curr->addMonths($monthsDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addMonth();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addMonth();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addMonth();
                }
            }

            // --- Prepare Mapping Output ---
            return collect($datesToProcess)->map(function ($date) use ($activity) {

                // Safely traverse relationships for Kategori details
                $kategoriId = optional(optional($activity->programKerja)->kategoriOutcome)->id_pj_categories;
                $kategoriName = optional(optional(optional($activity->programKerja)->kategoriOutcome)->penjadwalanKategori)->name;

                return [
                    'id' => (string) $activity->id,
                    'unique_id' => $activity->id.'_'.$date->format('Ymd'),
                    'nama' => $activity->nama_kegiatan, // Changed column name

                    // Nested Kategori mapping
                    'kategori' => $kategoriId,
                    'kategoriName' => $kategoriName,

                    'tanggalMulai' => $date->format('Y-m-d'),
                    'tanggalSelesai' => $date->format('Y-m-d'),
                    'hari' => Hari::fromCarbon($date)->value,

                    'jamMulai' => $activity->jam_mulai,
                    'jamSelesai' => $activity->jam_selesai,
                    'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,

                    // Program Kerja mapping
                    'programKerja' => $activity->programKerja ? [
                        'id' => $activity->programKerja->id,
                        'nama' => $activity->programKerja->nama_program_kerja,
                        'kode' => $activity->programKerja->kode_program_kerja,
                    ] : null,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'message' => 'Get project successfully',
            'data' => $mapped->values(),
        ], 200);
    }

    public function getProjectByUnit(Request $request, $unitName)
    {
        // 1. Find the Unit/Organization
        $unit = Organization::where('nama_organization', $unitName)->firstOrFail();

        // 2. Initial Query with nested relationships
        $query = TanggalPelaksanaanKegiatan::with([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'biWeeklyDates',
            'sasaranPeserta',
        ]);

        // 3. Filter by Unit (Through ProgramKerja -> id_organization)
        $query->whereHas('programKerja', function ($q) use ($unit) {
            $q->where('id_organization', $unit->id);
        });

        // 4. Filter Kategori (Optional)
        if ($request->has('kategori') && $request->kategori) {
            $query->whereHas('programKerja.kategoriOutcome', function ($q) use ($request) {
                $q->where('id_pj_categories', $request->kategori);
            });
        }

        // 5. Filter Date Range (Overlapping Logic)
        // Grouped properly so it doesn't break other whereHas clauses
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->where(function ($q) use ($request) {
                $q->where('tanggal_mulai_kegiatan', '<=', $request->end_date)
                    ->where('tanggal_selesai_kegiatan', '>=', $request->start_date);
            });
        } elseif ($request->has('start_date')) {
            $query->where('tanggal_selesai_kegiatan', '>=', $request->start_date);
        } elseif ($request->has('end_date')) {
            $query->where('tanggal_mulai_kegiatan', '<=', $request->end_date);
        }

        $activities = $query->orderBy('tanggal_mulai_kegiatan', 'desc')->get();

        // 6. Expand Activities using flatMap
        $mapped = $activities->flatMap(function ($activity) use ($request, $unitName) {

            // --- Setup Dates & Config ---
            $startDate = Carbon::parse($activity->tanggal_mulai_kegiatan);
            $endDate = Carbon::parse($activity->tanggal_selesai_kegiatan);
            $includeWeekend = (bool) $activity->pelaksanaan_termasuk_hari_weekend;

            // Request Filter Window
            $reqStart = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : $startDate->copy();
            $reqEnd = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : $endDate->copy();

            // Loop Boundaries
            $loopStart = $startDate->copy()->max($reqStart);
            $loopEnd = $endDate->copy()->min($reqEnd);

            if ($loopStart->gt($loopEnd)) {
                return [];
            }

            $datesToProcess = [];

            // Handle Enum Casting from Model
            $freq = $activity->frekuensi;

            // --- Generate Occurrences ---

            // CASE: Sekali (0)
            if ($freq === StatusFrekuensi::Sekali) {
                if ($startDate->betweenIncluded($reqStart, $reqEnd)) {
                    if ($includeWeekend || ! $startDate->isWeekend()) {
                        $datesToProcess[] = $startDate->copy();
                    }
                }
            }

            // CASE: Bi-Weekly (4)
            elseif ($freq === StatusFrekuensi::BiWeekly) {
                $biWeeklyConfig = $activity->biWeeklyDates;

                if ($biWeeklyConfig) {
                    $targetDays = [
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari1),
                        Hari::carbonDowFromIndo($biWeeklyConfig->hari2),
                    ];

                    $curr = $loopStart->copy();
                    while ($curr->lte($loopEnd)) {
                        if ($curr->isWeekend() && ! $includeWeekend) {
                            $curr->addDay();

                            continue;
                        }
                        if (in_array($curr->dayOfWeek, $targetDays)) {
                            $datesToProcess[] = $curr->copy();
                        }
                        $curr->addDay();
                    }
                }
            }

            // CASE: Harian (1)
            elseif ($freq === StatusFrekuensi::Harian) {
                $curr = $loopStart->copy();
                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addDay();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addDay();
                }
            }

            // CASE: Mingguan (2)
            elseif ($freq === StatusFrekuensi::Mingguan) {
                $curr = $startDate->copy();
                if ($curr->lt($loopStart)) {
                    $weeksDiff = $curr->diffInWeeks($loopStart);
                    $curr->addWeeks($weeksDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addWeek();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addWeek();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addWeek();
                }
            }

            // CASE: Bulanan (3)
            elseif ($freq === StatusFrekuensi::Bulanan) {
                $curr = $startDate->copy();
                if ($curr->lt($loopStart)) {
                    $monthsDiff = $curr->diffInMonths($loopStart);
                    $curr->addMonths($monthsDiff);
                    if ($curr->lt($loopStart)) {
                        $curr->addMonth();
                    }
                }

                while ($curr->lte($loopEnd)) {
                    if ($curr->isWeekend() && ! $includeWeekend) {
                        $curr->addMonth();

                        continue;
                    }
                    $datesToProcess[] = $curr->copy();
                    $curr->addMonth();
                }
            }

            // --- Prepare Mapping Output ---
            return collect($datesToProcess)->map(function ($date) use ($activity, $unitName) {

                // Safely traverse relationships
                $kategoriId = optional(optional($activity->programKerja)->kategoriOutcome)->id_pj_categories;
                $kategoriName = optional(optional(optional($activity->programKerja)->kategoriOutcome)->penjadwalanKategori)->name;

                return [
                    'id' => (string) $activity->id,
                    'unique_id' => $activity->id.'_'.$date->format('Ymd'),
                    'nama' => $activity->nama_kegiatan,

                    // Nested Kategori mapping
                    'kategori' => $kategoriId,
                    'kategoriName' => $kategoriName,

                    'tanggalMulai' => $date->format('Y-m-d'),
                    'tanggalSelesai' => $date->format('Y-m-d'),
                    'hari' => Hari::fromCarbon($date),

                    'jamMulai' => $activity->jam_mulai,
                    'jamSelesai' => $activity->jam_selesai,
                    'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,

                    // Expose the unit name for clarity on the frontend
                    'unit' => $unitName,

                    // Program Kerja mapping
                    'programKerja' => $activity->programKerja ? [
                        'id' => $activity->programKerja->id,
                        'nama' => $activity->programKerja->nama_program_kerja,
                        'kode' => $activity->programKerja->kode_program_kerja,
                        'statusApproval' => optional($activity->programKerja->status_approval)->value, // Optional: exposes enum value
                    ] : null,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'message' => "Get project for unit {$unitName} successfully",
            'data' => $mapped->values(),
        ], 200);
    }

    public function getPenjadwalanKelas(Request $request)
    {
        // 1. Base Query with Eager Loading to prevent N+1 queries
        $query = PenjadwalanKelas::with([
            'kelas.organization',
            'kelas.jenjang', // If you have a Jenjang model
            'jamIstirahat',
        ]);

        // 2. Optional Filter: By Unit Name (e.g., "SMA", "SMP")
        if ($request->has('unit_name') && $request->unit_name) {
            $unitName = $request->unit_name;
            $query->whereHas('kelas.organization', function ($q) use ($unitName) {
                $q->where('nama_organization', $unitName);
            });
        }

        // 3. Optional Filter: By specific Kelas ID
        if ($request->has('kelas_id') && $request->kelas_id) {
            $query->where('id_kelas', $request->kelas_id);
        }

        // Optional: Order by Class name so the data is grouped nicely
        $schedules = $query->get()->sortBy(function ($jadwal) {
            return optional($jadwal->kelas)->nama_kelas.'-'.$jadwal->nama_hari;
        });

        // 4. Map to Frontend-Friendly JSON
        $mapped = $schedules->map(function ($jadwal) {

            // Map break times neatly into an array of objects
            $istirahat = $jadwal->jamIstirahat->map(function ($break) {
                return [
                    'id' => (string) $break->id,
                    'mulai' => $break->jam_mulai,
                    'selesai' => $break->jam_selesai,
                ];
            })->values()->toArray();

            // Map the Kelas detail safely
            $kelasDetail = $jadwal->kelas ? [
                'id' => (string) $jadwal->kelas->id,
                'nama' => $jadwal->kelas->nama_kelas,
                'durasiPerJp' => (int) $jadwal->kelas->durasi_per_jp, // e.g., 45 (minutes)
                'jumlahJpPerMinggu' => (int) $jadwal->kelas->jumlah_jp_per_minggu,
                'unit' => optional($jadwal->kelas->organization)->nama_organization,
                'jenjang' => optional($jadwal->kelas->jenjang)->nama_jenjang, // Assuming 'nama_jenjang' exists
            ] : null;

            return [
                'id' => (string) $jadwal->id,
                'hari' => $jadwal->nama_hari,

                // Group the times logically for the UI
                'waktuSekolah' => [
                    'mulai' => $jadwal->jam_mulai_sekolah,
                    'selesai' => $jadwal->jam_selesai_sekolah,
                ],
                'waktuPembelajaran' => [
                    'mulai' => $jadwal->jam_efektif_mulai_pembelajaran,
                    'selesai' => $jadwal->jam_efektif_selesai_pembelajaran,
                ],

                // Attach nested relationships
                'istirahat' => $istirahat,
                'kelas' => $kelasDetail,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Get class schedules successfully',
            'data' => $mapped->values(), // values() resets the array keys after sorting
        ], 200);
    }

    public function getPembelajaran() {}

    // TODO: FIX THIS
    public function getConflictedCount(Request $request)
    {
        $user = auth()->user();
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

    public function getActivity($id)
    {
        $activity = PenjadwalanAktivitas::with([
            'kategori',
            'unit',
            'organisasi',
        ])->findOrFail($id);

        // Get approvals
        $approvals = PenjadwalanAktivitasApproval::where(
            'activity_id',
            $activity->id,
        )
            ->with('unit')
            ->get()
            ->keyBy(function ($approval) {
                return $approval->unit
                    ? $approval->unit->nama_organization
                    : 'Unknown';
            })
            ->map(function ($approval) {
                return $approval->status;
            });

        // Get units
        $units = PenjadwalanAktivitasApproval::where(
            'activity_id',
            $activity->id,
        )
            ->with('unit')
            ->get()
            ->pluck('unit.nama_organization')
            ->filter()
            ->values();

        $frequency = [
            'type' => $activity->frekuensi ?? null,
            'name' => $activity->frekuensi->name ?? null,
        ];

        $mapped = [
            'id' => (string) $activity->id,
            'nama' => $activity->nama,
            'kategori' => $activity->kategori,
            'kategoriName' => $activity->kategori_relation
                ? $activity->kategori_relation->name
                : null,
            'tanggalMulai' => $activity->tanggal_mulai,
            'tanggalSelesai' => $activity->tanggal_selesai,
            'jamMulai' => $activity->jam_mulai,
            'jamSelesai' => $activity->jam_selesai,
            'createdBy' => $activity->unit
                ? $activity->unit->nama_organization
                : null,
            'createdAt' => $activity->created_at
                ? $activity->created_at->toIso8601String()
                : null,
            'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
            'units' => $units->isEmpty() ? [] : $units->toArray(),
            'frekuensi' => $frequency,
        ];

        return response()->json(
            [
                'success' => true,
                'message' => 'Get activity successfully',
                'data' => $mapped,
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

    public function approveActivity(Request $request, $id)
    {
        $user = $request->user();

        $request->validate([
            'status' => 'nullable|in:approved,rejected,pending',
        ]);

        if (! $user->id_organization) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Access denied. You are not part of a Unit (Organization).',
                ],
                403,
            );
        }

        $activity = PenjadwalanAktivitas::find($id);
        if (! $activity) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Activity not found.',
                ],
                404,
            );
        }

        $approval = PenjadwalanAktivitasApproval::where('activity_id', $id)
            ->where('unit_id', $user->id_organization)
            ->first();

        if (! $approval) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Your unit is not assigned to approve this activity.',
                ],
                403,
            );
        }

        $statusToSet = $request->input('status', 'approved'); // Default to 'approved'

        // check if status is not either approved, rejected, or pending
        if (! in_array($statusToSet, ['approved', 'rejected', 'pending'])) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Invalid status.',
                ],
                400,
            );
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

        return response()->json(
            [
                'success' => true,
                'message' => 'Activity '.
                    $statusToSet.
                    ' successfully by '.
                    $user->organization->nama_organization,
                'data' => [
                    'activity_id' => $id,
                    'unit' => $user->organization->nama_organization,
                    'status' => $statusToSet,
                    'updated_at' => $approval->updated_at,
                ],
            ],
            200,
        );
    }
}
