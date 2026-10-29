<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPenjadwalanEvent;
use App\Slug\PicProject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Enums\KategoriOrganization;

class PenjadwalanApiController extends Controller
{
    public function getActivities(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->load('organization');
        }

        $cacheVersion = \App\Utils\Cache\CacheStd::getActivitiesCacheVersion();
        $projectsCacheVersion = \App\Utils\Cache\CacheStd::getProjectsCacheVersion();
        $scheduleCacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $userId = $user ? $user->id : 0;
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "activities_list:red_blue_v1:{$cacheVersion}:{$projectsCacheVersion}:{$scheduleCacheVersion}:user_{$userId}:q_{$queryParams}";

        $mapped = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request, $user) {
            $kelas = $request->has('id_kelas') ? Kelas::find($request->input('id_kelas')) : null;

            // 1. Setup Eager Loading Relations
            // We load relations through the parent `penjadwalanAktivitas`
            $withRelations = [
                'penjadwalanAktivitas.kategori',
                'penjadwalanAktivitas.unit',
                'penjadwalanAktivitas.organisasi',
                'penjadwalanAktivitas.tanggalPelaksanaanKegiatan.statusWarnaKegiatan',
                'penjadwalanAktivitas.approvals.unit', // **IMPORTANT:** Add this relation to avoid N+1 queries
            ];

            // Handle conditional eager loading for 'sasaranPesertaEvent' based on Kelas
            if ($kelas) {
                $withRelations['penjadwalanAktivitas.sasaranPesertaEvent'] = function ($q) use ($kelas) {
                    $q->where('id_jenjang', $kelas->id_jenjang)
                        ->with(['jenjang', 'satuanPeserta']);
                };
            } else {
                $withRelations[] = 'penjadwalanAktivitas.sasaranPesertaEvent.jenjang';
                $withRelations[] = 'penjadwalanAktivitas.sasaranPesertaEvent.satuanPeserta';
            }

            // Initialize Query from the EVENT table, not the Parent table
            $query = TanggalFrekuensiPenjadwalanEvent::with($withRelations);

            // 2. Filter Parent Data (Kategori, Role, Kelas)
            $query->whereHas('penjadwalanAktivitas', function ($q) use ($request, $user, $kelas) {
                $q->whereHas('tanggalPelaksanaanKegiatan', fn ($eventQuery) => $eventQuery->forSchedulingApi());

                // Filter unit
                if ($request->has('id_unit') && $request->id_unit) {
                    $q->where('created_by', $request->id_unit);
                }

                // Filter Kategori
                if ($request->has('kategori') && $request->kategori) {
                    $q->where('kategori', $request->kategori);
                }

                // Filter Status Warna
                if ($request->filled('id_status_warna_kegiatan')) {
                    $q->whereHas('tanggalPelaksanaanKegiatan', function ($sq) use ($request) {
                        $sq->where('id_status_warna_kegiatan', $request->id_status_warna_kegiatan);
                    });
                }

                if ($request->filled('status_warna')) {
                    $q->whereHas('tanggalPelaksanaanKegiatan.statusWarnaKegiatan', function ($sq) use ($request) {
                        $sq->where('status', 'like', '%' . $request->status_warna . '%');
                    });
                }

                $isPendidikan = $user && optional($user->defaultOrganization())->kategori === KategoriOrganization::Pendidikan;
                $hasKelasFilter = $kelas !== null;

                $bypassAccessControl = $isPendidikan && $hasKelasFilter;

                // Filter Role Organization
                if (! $user->hasRole(['PLH', 'SUPER_ADMIN']) && !$bypassAccessControl) {
                    $q->where(function ($queryGroup) use ($user) {
                        $orgIds = $user->organizationIds();

                        if ($user->hasRole('PIC')) {
                            $picOrgIds = ProgramKerja::whereHas('aktor', function ($sq) use ($user) {
                                $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                    ->where('id_peran', PicProject::getId());
                            })->pluck('id_organization')->toArray();
                            $orgIds = array_merge($orgIds, $picOrgIds);
                        }

                        if (!empty($orgIds)) {
                            $queryGroup->whereIn('created_by', array_unique($orgIds));
                        } else {
                            $queryGroup->whereRaw('1 = 0');
                        }
                    });
                }

                // Filter Jenjang/Kelas
                if ($hasKelasFilter) {
                    $q->whereHas('sasaranPesertaEvent', function ($sq) use ($kelas) {
                        $sq->where('id_jenjang', $kelas->id_jenjang);
                    });
                }

                // exclude all activities that has program kerja
                $q->whereNull('id_program_kerja');
            });

            // Filter active/nonactive
            if (!$request->has('show_nonactive') || $request->input('show_nonactive') != 1) {
                $query->where('is_active', 1)
                    ->whereHas('penjadwalanAktivitas', function ($q) {
                        $q->where('is_active', 1);
                    });
            }

            // 3. Filter Date Range (Applied directly to the specific event occurrence)
            if ($request->has('start_date') && $request->has('end_date')) {
                $query->whereBetween('tanggal_mulai', [$request->start_date, $request->end_date]);
            } elseif ($request->has('start_date')) {
                $query->where('tanggal_mulai', '>=', $request->start_date);
            } elseif ($request->has('end_date')) {
                $query->where('tanggal_mulai', '<=', $request->end_date);
            }

            // Execute query
            $events = $query->orderBy('tanggal_mulai', 'desc')->get();

            $kelasId = $request->input('id_kelas') ?? $request->input('kelas');
            $allDates = $events->pluck('tanggal_mulai')->unique()->toArray();
            $efektifHelper = new \App\Utils\Penjadwalan\PenjadwalanEfektifHelper($allDates, null, $kelasId);

            // 4. Map to Nested JSON Structure (No more looping to generate dates!)
            return $events->map(function ($event) use ($efektifHelper) {
                $activity = $event->penjadwalanAktivitas;

                // Safety check in case of orphaned records
                if (! $activity) {
                    return null;
                }

                $date = Carbon::parse($event->tanggal_mulai);

                // Fetch Approvals (Ideally from an eager-loaded relation: $activity->approvals)
                // Kept DB query here as fallback if relation isn't set up yet, but strongly advise using relation.
                $approvalsQuery = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)->with('unit')->get();

                $approvals = $approvalsQuery->keyBy(
                    fn($a) => optional($a->unit)->nama_organization ?? 'Unknown'
                )->map(fn($a) => $a->status);

                $units = $approvalsQuery->pluck('unit.nama_organization')
                    ->filter()
                    ->values();

                $jenjangIds = $activity->sasaranPesertaEvent->pluck('id_jenjang')->toArray();
                $isInsideEffective = $efektifHelper->isInsideEffective(
                    $event->tanggal_mulai,
                    $event->jam_mulai,
                    $event->jam_selesai,
                    $jenjangIds
                );

                return [
                    // --- OCCURRENCE DATA ---
                    'id' => $event->id, // ID of the specific date occurrence
                    'unique_id' => $activity->id . '_' . $date->format('Ymd'),
                    'is_active' => $activity->is_active ? (bool) $event->is_active : false,
                    'is_parent_active' => (bool) $activity->is_active,
                    'tanggalMulai' => $event->tanggal_mulai,
                    'tanggalSelesai' => $event->tanggal_selesai,
                    'jamMulai' => $event->jam_mulai,
                    'jamSelesai' => $event->jam_selesai,
                    'hari' => Hari::fromCarbon($date)->value ?? null,
                    'is_inside_effective' => $isInsideEffective,
                    'nama' => $activity->nama,
                    'kategori' => $activity->kategori,
                    'kategoriName' => optional($activity->kategori_relation)->name ?? null,
                    'rentangTanggalMulai' => $activity->tanggal_mulai,
                    'rentangTanggalSelesai' => $activity->tanggal_selesai,
                    'frekuensi' => optional($activity->frekuensi)->getLabel(),
                    'createdBy' => optional($activity->unit)->nama_organization,
                    'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,
                    'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
                    'units' => $units,
                    'activity' => $activity,
                    'id_status_warna_kegiatan' => $activity->tanggalPelaksanaanKegiatan?->id_status_warna_kegiatan,
                    'status_warna' => $activity->tanggalPelaksanaanKegiatan?->statusWarnaKegiatan ? [
                        'id' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->id,
                        'status' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->status,
                        'kode_hex' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->kode_hex,
                        'makna' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->makna,
                        'masuk_grid' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->masuk_grid,
                        'dihitung_sebagai_hari_terdampak' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                        'contoh' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->contoh,
                        'cara_baca' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->cara_baca,
                    ] : null,
                    'statusWarna' => $activity->tanggalPelaksanaanKegiatan?->statusWarnaKegiatan ? [
                        'id' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->id,
                        'status' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->status,
                        'kode_hex' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->kode_hex,
                        'makna' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->makna,
                        'masuk_grid' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->masuk_grid,
                        'dihitung_sebagai_hari_terdampak' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                        'contoh' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->contoh,
                        'cara_baca' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->cara_baca,
                    ] : null,
                    'sasaranPeserta' => $activity->sasaranPesertaEvent->map(function ($sasaran) {
                        return [
                            'jumlah_peserta' => $sasaran->jumlah_peserta,
                            'jenjang' => optional($sasaran->jenjang)->jenjang,
                            'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                        ];
                    }),

                ];
            })->filter()->values(); // Filter out nulls and reset keys
        });

        return response()->json([
            'success' => true,
            'message' => 'Get activities successfully',
            'data' => $mapped,
        ], 200);
    }

    // DEPRECATED
    public function getActivitiesByUnit(Request $request, $unitName)
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getActivitiesCacheVersion();
        $projectsCacheVersion = \App\Utils\Cache\CacheStd::getProjectsCacheVersion();
        $scheduleCacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "activities_unit:red_blue_v1:{$cacheVersion}:{$projectsCacheVersion}:{$scheduleCacheVersion}:unit_{$unitName}:q_{$queryParams}";

        $mapped = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request, $unitName) {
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

            $query->whereHas('tanggalPelaksanaanKegiatan', fn ($eventQuery) => $eventQuery->forSchedulingApi());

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

            // Filter active/nonactive
            if (!$request->has('show_nonactive') || $request->input('show_nonactive') != 1) {
                $query->where('is_active', 1);
            }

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

            $start = $request->input('start_date') ?? $activities->min('tanggal_mulai');
            $end = $request->input('end_date') ?? $activities->max('tanggal_selesai');
            $kelasId = $request->input('id_kelas') ?? $request->input('kelas');
            $efektifHelper = new \App\Utils\Penjadwalan\PenjadwalanEfektifHelper($start, $end, $kelasId);

            // 5. Expand Recurring Events (Same logic as getActivities)
            return $activities->flatMap(function ($activity) use ($request, $efektifHelper) {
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
                        fn($a) => optional($a->unit)->nama_organization ??
                            'Unknown',
                    )
                    ->map(fn($a) => $a->status);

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
                    $efektifHelper,
                ) {
                    $jenjangIds = $activity->sasaranPesertaEvent->pluck('id_jenjang')->toArray();
                    $isInsideEffective = $efektifHelper->isInsideEffective(
                        $date->format('Y-m-d'),
                        $activity->jam_mulai,
                        $activity->jam_selesai,
                        $jenjangIds
                    );

                    return [
                        'id' => $activity->id,
                        'unique_id' => $activity->id . '_' . $date->format('Ymd'),
                        'is_active' => (bool) $activity->is_active,
                        'is_parent_active' => (bool) $activity->is_active,
                        'nama' => $activity->nama,
                        'kategori' => $activity->kategori,

                        // Using Calculated Date
                        'tanggalMulai' => $date->format('Y-m-d'),
                        'tanggalSelesai' => $date->format('Y-m-d'),

                        'jamMulai' => $activity->jam_mulai,
                        'jamSelesai' => $activity->jam_selesai,
                        'is_inside_effective' => $isInsideEffective,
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
        // 1. Fetch the specific occurrence (event) and eager-load the parent template
        $event = TanggalFrekuensiPenjadwalanEvent::with([
            'penjadwalanAktivitas.kategori',
            'penjadwalanAktivitas.unit',
            'penjadwalanAktivitas.organisasi',
            'penjadwalanAktivitas.tanggalPelaksanaanKegiatan.statusWarnaKegiatan',
            'penjadwalanAktivitas.sasaranPesertaEvent.jenjang',
            'penjadwalanAktivitas.sasaranPesertaEvent.satuanPeserta',
        ])->whereHas('penjadwalanAktivitas.tanggalPelaksanaanKegiatan', fn ($query) => $query->forSchedulingApi())
            ->findOrFail($id);

        $activity = $event->penjadwalanAktivitas;
        $date = Carbon::parse($event->tanggal_mulai);

        // 2. Fetch approvals for the parent activity
        $approvalsList = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
            ->with('unit')
            ->get();

        $approvals = $approvalsList->keyBy(
            fn($a) => optional($a->unit)->nama_organization ?? 'Unknown'
        )->map(fn($a) => $a->status);

        $units = $approvalsList->pluck('unit.nama_organization')
            ->filter()
            ->values();

        $kelasId = request('id_kelas') ?? request('kelas');
        $efektifHelper = new \App\Utils\Penjadwalan\PenjadwalanEfektifHelper([$event->tanggal_mulai], null, $kelasId);
        $jenjangIds = $activity->sasaranPesertaEvent->pluck('id_jenjang')->toArray();
        $isInsideEffective = $efektifHelper->isInsideEffective(
            $event->tanggal_mulai,
            $event->jam_mulai,
            $event->jam_selesai,
            $jenjangIds
        );

        // 3. Map Data (Root = Occurrence, Nested = Parent Template)
        $mapped = [
            // --- OCCURRENCE DATA ---
            'id' => $event->id,
            'unique_id' => $activity->id . '_' . $date->format('Ymd'),
            'is_active' => $activity->is_active ? (bool) $event->is_active : false,
            'is_parent_active' => (bool) $activity->is_active,
            'tanggalMulai' => $event->tanggal_mulai,
            'tanggalSelesai' => $event->tanggal_selesai,
            'jamMulai' => $event->jam_mulai,
            'jamSelesai' => $event->jam_selesai,
            'hari' => Hari::fromCarbon($date)->value ?? null,
            'is_inside_effective' => $isInsideEffective,

            // --- PARENT TEMPLATE DATA ---
            'nama' => $activity->nama,
            'kategori' => $activity->kategori,
            'kategoriName' => optional($activity->kategori_relation())->name,
            'rentangTanggalMulai' => $activity->tanggal_mulai,
            'rentangTanggalSelesai' => $activity->tanggal_selesai,
            'frekuensi' => optional($activity->frekuensi)->getLabel(),
            'createdBy' => optional($activity->unit)->nama_organization,
            'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,
            'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
            'units' => $units->toArray(),
            'activity' => $activity,
            'id_status_warna_kegiatan' => $activity->tanggalPelaksanaanKegiatan?->id_status_warna_kegiatan,
            'status_warna' => $activity->tanggalPelaksanaanKegiatan?->statusWarnaKegiatan ? [
                'id' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->id,
                'status' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->status,
                'kode_hex' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->kode_hex,
                'makna' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->makna,
                'masuk_grid' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->masuk_grid,
                'dihitung_sebagai_hari_terdampak' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                'contoh' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->contoh,
                'cara_baca' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->cara_baca,
            ] : null,
            'statusWarna' => $activity->tanggalPelaksanaanKegiatan?->statusWarnaKegiatan ? [
                'id' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->id,
                'status' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->status,
                'kode_hex' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->kode_hex,
                'makna' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->makna,
                'masuk_grid' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->masuk_grid,
                'dihitung_sebagai_hari_terdampak' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                'contoh' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->contoh,
                'cara_baca' => $activity->tanggalPelaksanaanKegiatan->statusWarnaKegiatan->cara_baca,
            ] : null,
            'sasaranPeserta' => $activity->sasaranPesertaEvent->map(function ($sasaran) {
                return [
                    'jumlah_peserta' => $sasaran->jumlah_peserta,
                    'jenjang' => optional($sasaran->jenjang)->jenjang,
                    'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                ];
            }),

        ];

        return response()->json([
            'success' => true,
            'message' => 'Get event activity successfully',
            'data' => $mapped,
        ], 200);
    }

    public function updateActivity(Request $request, $id)
    {
        // 1. Find the occurrence and load the parent template to check boundaries
        $event = TanggalFrekuensiPenjadwalanEvent::with('penjadwalanAktivitas')->findOrFail($id);
        $parent = $event->penjadwalanAktivitas;

        // 2. Standard format validation
        $validated = $request->validate([
            'tanggalMulai' => 'sometimes|date',
            'tanggalSelesai' => 'sometimes|date|after_or_equal:tanggalMulai',
            'jamMulai' => 'sometimes|date_format:H:i:s',
            'jamSelesai' => 'sometimes|date_format:H:i:s|after:jamMulai',
        ]);

        // 3. Determine the final dates we are trying to save
        // (If the request didn't include a new date, we check against the existing one)
        $proposedTanggalMulai = $validated['tanggalMulai'] ?? $event->tanggal_mulai;
        $proposedTanggalSelesai = $validated['tanggalSelesai'] ?? $event->tanggal_selesai;

        // 4. Boundary Validation against Parent's Rentang Tanggal
        $parentStart = Carbon::parse($parent->tanggal_mulai)->startOfDay();
        $parentEnd = Carbon::parse($parent->tanggal_selesai)->endOfDay();

        $inputStart = Carbon::parse($proposedTanggalMulai)->startOfDay();
        $inputEnd = Carbon::parse($proposedTanggalSelesai)->startOfDay();

        if ($inputStart->lt($parentStart) || $inputEnd->gt($parentEnd)) {
            return response()->json([
                'success' => false,
                'message' => 'Validation Error: Tanggal frekuensi aktivitas tidak boleh berada di luar rentang tanggal aktivitas (' . $parent->tanggal_mulai . ' s/d ' . $parent->tanggal_selesai . ').',
            ], 422);
        }

        // 5. If validation passes, apply the updates
        if (isset($validated['tanggalMulai'])) {
            $event->tanggal_mulai = $validated['tanggalMulai'];
        }
        if (isset($validated['tanggalSelesai'])) {
            $event->tanggal_selesai = $validated['tanggalSelesai'];
        }
        if (isset($validated['jamMulai'])) {
            $event->jam_mulai = $validated['jamMulai'];
        }
        if (isset($validated['jamSelesai'])) {
            $event->jam_selesai = $validated['jamSelesai'];
        }

        $event->save();

        // 6. Map the updated data to return
        $mapped = [
            'id' => $event->id,
            'id_penjadwalan_aktivitas' => $event->id_penjadwalan_aktivitas,
            'tanggalMulai' => $event->tanggal_mulai,
            'tanggalSelesai' => $event->tanggal_selesai,
            'jamMulai' => $event->jam_mulai,
            'jamSelesai' => $event->jam_selesai,
            'hari' => Hari::fromCarbon(Carbon::parse($event->tanggal_mulai))->value ?? null,
            'updatedAt' => $event->updated_at->toIso8601String(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Event occurrence updated successfully',
            'data' => $mapped,
        ], 200);
    }

    public function approveActivity(Request $request, $id)
    {
        $user = $request->user();

        $request->validate([
            'status' => 'nullable|in:approved,rejected,pending',
        ]);

        if (! $user->organizationId()) {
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
            ->where('unit_id', $user->organizationId())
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
                'unit_id' => $user->organizationId(),
            ]);
        } else {
            // If rejected or pending, REMOVE from PenjadwalanAktivitasUnit
            // This keeps the table clean if they change their mind
            PenjadwalanAktivitasUnit::where('activity_id', $id)
                ->where('unit_id', $user->organizationId())
                ->delete();
        }

        return response()->json(
            [
                'success' => true,
                'message' => 'Activity ' .
                    $statusToSet .
                    ' successfully by ' .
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

    public function toggleActiveOccurrence($id)
    {
        $event = TanggalFrekuensiPenjadwalanEvent::findOrFail($id);
        $event->is_active = !$event->is_active;
        $event->save();

        return response()->json([
            'success' => true,
            'message' => 'Occurrence active status toggled',
            'data' => [
                'id' => $event->id,
                'is_active' => $event->is_active
            ]
        ], 200);
    }

    public function toggleActiveParent($id)
    {
        $parent = PenjadwalanAktivitas::findOrFail($id);
        $parent->is_active = !$parent->is_active;
        $parent->save();

        return response()->json([
            'success' => true,
            'message' => 'Parent event active status toggled',
            'data' => [
                'id' => $parent->id,
                'is_active' => $parent->is_active
            ]
        ], 200);
    }
}
