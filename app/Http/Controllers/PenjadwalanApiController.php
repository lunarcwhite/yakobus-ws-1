<?php

namespace App\Http\Controllers;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PenjadwalanApiController extends Controller
{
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

        if ($request->has('id_kelas')) {
            $kelas = Kelas::find($request->input('id_kelas'));

            if ($kelas) {
                // Filter the Activity itself to ensure it matches the jenjang of the Kelas
                $query->whereHas('sasaranPesertaEvent', function ($q) use ($kelas) {
                    $q->where('id_jenjang', $kelas->id_jenjang);
                });

                // Filter the nested relationship so it only loads the matched sasaranPesertaEvent
                $query->with(['sasaranPesertaEvent' => function ($q) use ($kelas) {
                    $q->where('id_jenjang', $kelas->id_jenjang)
                        ->with(['jenjang', 'satuanPeserta']);
                }]);
            }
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

        $user = Auth::user();

        if (! $user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $query->where('created_by', $user->id_organization);
        }

        $activities = $query->orderBy('tanggal_mulai', 'desc')->get();

        // 3. FLATMAP: Expands 1 DB row into Multiple JSON Objects
        $mapped = $activities->flatMap(function ($activity) use ($request) {
            // --- A. Setup Dates & Config ---
            $startDate = Carbon::parse($activity->tanggal_mulai);
            $endDate = Carbon::parse($activity->tanggal_selesai);
            $includeWeekend = $activity->pelaksanaan_termasuk_hari_weekend ?? false;
            // $includeWeekend = false;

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
            // if ($freq === StatusFrekuensi::Sekali) {
            //     // Check if single date is strictly within the requested window
            //     if ($startDate->betweenIncluded($reqStart, $reqEnd)) {
            //         // Check weekend rule
            //         if ($includeWeekend || ! $startDate->isWeekend()) {
            //             $datesToProcess[] = $startDate->copy();
            //         }
            //     }
            // }

            // CASE: Bi-Weekly (4)
            if ($freq === StatusFrekuensi::BiWeekly) {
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
                    'id' => $activity->id,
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
                    'frekuensi' => $activity->frekuensi->getLabel(),
                    'approvals' => $approvals->isEmpty()
                        ? (object) []
                        : $approvals,
                    'units' => $units,
                    'sasaranPeserta' => $activity->sasaranPesertaEvent->map(function ($sasaran) {
                        return [
                            'jumlah_peserta' => $sasaran->jumlah_peserta,
                            'jenjang' => optional($sasaran->jenjang)->jenjang,
                            'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                        ];
                    }),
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
            'programKerja',
            'sasaranPesertaEvent',
            // Optional: if you want program info
        ]);

        if ($request->has('id_kelas')) {
            $kelas = Kelas::find($request->input('id_kelas'));

            if ($kelas) {
                // Filter the Activity itself to ensure it matches the jenjang of the Kelas
                $query->whereHas('sasaranPesertaEvent', function ($q) use ($kelas) {
                    $q->where('id_jenjang', $kelas->id_jenjang);
                });

                // Filter the nested relationship so it only loads the matched sasaranPesertaEvent
                $query->with(['sasaranPesertaEvent' => function ($q) use ($kelas) {
                    $q->where('id_jenjang', $kelas->id_jenjang)
                        ->with(['jenjang', 'satuanPeserta']);
                }]);
            }
        }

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
            // if ($freq === StatusFrekuensi::Sekali) {
            //     if ($startDate->betweenIncluded($reqStart, $reqEnd)) {
            //         if ($includeWeekend || ! $startDate->isWeekend()) {
            //             $datesToProcess[] = $startDate->copy();
            //         }
            //     }
            // }

            // CASE: Bi-Weekly (4)
            if ($freq === StatusFrekuensi::BiWeekly) {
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
                    'id' => $activity->id,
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
                    'frekuensi' => $activity->frekuensi->getLabel(),
                    'approvals' => $approvals->isEmpty()
                        ? (object) []
                        : $approvals,
                    'units' => $units->isEmpty() ? [] : $units->toArray(),
                    'sasaranPeserta' => $activity->sasaranPesertaEvent->map(function ($sasaran) {
                        return [
                            'jumlah_peserta' => $sasaran->jumlah_peserta,
                            'jenjang' => optional($sasaran->jenjang)->jenjang,
                            'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                        ];
                    }),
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

    public function getActivity($id)
    {
        $activity = PenjadwalanAktivitas::with([
            'kategori',
            'unit',
            'organisasi',
            'sasaranPesertaEvent.jenjang',       // Eager load nested relationship
            'sasaranPesertaEvent.satuanPeserta', // Eager load nested relationship
        ])->findOrFail($id);

        // Get approvalsx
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
            'id' => $activity->id,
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

            // Loop through the collection and format each item
            'sasaranPeserta' => $activity->sasaranPesertaEvent->map(function ($sasaran) {
                return [
                    'jumlah_peserta' => $sasaran->jumlah_peserta,
                    'jenjang' => optional($sasaran->jenjang)->jenjang,
                    'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                ];
            }),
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

    public function updateActivity(Request $request, $id)
    {
        $activity = PenjadwalanAktivitas::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'sometimes|string|max:255',
            'kategori' => 'sometimes|string|exists:pj_categories,id',
            'tanggalMulai' => 'sometimes|date',
            'tanggalSelesai' => 'sometimes|date|after_or_equal:tanggalMulai',
            'jamMulai' => 'sometimes|date_format:H:i:s',
            'jamSelesai' => 'sometimes|date_format:H:i:s|after:jamMulai',
            'frekuensi' => 'sometimes',
        ]);

        // Update main fields (map camelCase to snake_case)
        if (isset($validated['nama'])) {
            $activity->nama = $validated['nama'];
        }
        if (isset($validated['kategori'])) {
            $activity->kategori = $validated['kategori']; // foreign key to kategori table
        }
        if (isset($validated['tanggalMulai'])) {
            $activity->tanggal_mulai = $validated['tanggalMulai'];
        }
        if (isset($validated['tanggalSelesai'])) {
            $activity->tanggal_selesai = $validated['tanggalSelesai'];
        }
        if (isset($validated['jamMulai'])) {
            $activity->jam_mulai = $validated['jamMulai'];
        }
        if (isset($validated['jamSelesai'])) {
            $activity->jam_selesai = $validated['jamSelesai'];
        }

        // Handle frekuensi (enum)
        if (isset($validated['frekuensi'])) {
            $frekuensiInput = $validated['frekuensi'];
            $frekuensiValue = is_array($frekuensiInput)
                ? ($frekuensiInput['type'] ?? null)
                : $frekuensiInput;

            // Optional: validate that the value exists in the enum
            if (! is_null($frekuensiValue) && ! in_array($frekuensiValue, array_column(StatusFrekuensi::cases(), 'value'))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid frekuensi value',
                ]);
            }

            $activity->frekuensi = $frekuensiValue;
        }

        $activity->save();

        $mapped = [
            'id' => $activity->id,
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
            'units' => $id
                ? $activity->unit->nama_organization : null,
            'frekuensi' => $activity->frekuensi,
        ];

        // Return the updated activity using the same structure as getActivity
        return response()->json([
            'success' => true,
            'message' => 'Activity updated successfully',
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
