<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Enums\Hari;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log as FacadesLog;
use App\Enums\KategoriOrganization;

class PenjadwalanProjectApiController extends Controller
{
    /**
     * Return projects (all units).
     */
    public function getProject(Request $request)
    {
        $user = Auth::user();
        $userId = $user ? $user->id : 0;
        $cacheVersion = \App\Utils\Cache\CacheStd::getProjectsCacheVersion();
        $scheduleCacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "projects_list:pic_scope_v3_overlap:red_blue_v2_origin:{$cacheVersion}:{$scheduleCacheVersion}:user_{$userId}:q_{$queryParams}";

        $mapped = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request) {
            $query = $this->buildBaseQuery($request);
            $events = $query->orderBy('tanggal_mulai', 'desc')->get();

            return $this->mapEvents($events, $request)->values();
        });

        return response()->json([
            'success' => true,
            'message' => 'Get project successfully',
            'data' => $mapped,
        ], 200);
    }

    /**
     * Return projects for a specific unit/organization (by name).
     */
    public function getProjectByUnit(Request $request, $unitName)
    {
        $user = Auth::user();
        $userId = $user ? $user->id : 0;
        $cacheVersion = \App\Utils\Cache\CacheStd::getProjectsCacheVersion();
        $scheduleCacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "projects_unit:pic_scope_v3_overlap:red_blue_v2_origin:{$cacheVersion}:{$scheduleCacheVersion}:unit_{$unitName}:user_{$userId}:q_{$queryParams}";

        $mapped = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request, $unitName) {
            $unit = Organization::where('nama_organization', $unitName)->firstOrFail();

            $query = $this->buildBaseQuery($request);

            // filter by organization through programKerja
            $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($unit) {
                $q->where('id_organization', $unit->id);
            });

            $events = $query->orderBy('tanggal_mulai', 'desc')->get();

            return $this->mapEvents($events, $request, $unitName)->values();
        });

        return response()->json([
            'success' => true,
            'message' => "Get project for unit {$unitName} successfully",
            'data' => $mapped,
        ], 200);
    }

    /**
     * GET ONE occurrence by activity id + date (YYYY-MM-DD)
     *
     * Routes idea:
     * GET /api/projects/{id}/{date}
     * GET /api/projects/{id}?date=YYYY-MM-DD
     */
    public function getOneProject($id)
    {
        // 1. Fetch Occurrence
        $event = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.kategoriOutcome.penjadwalanKategori',
            'tanggalPelaksanaanKegiatan.sasaranPeserta.jenjang',
            'tanggalPelaksanaanKegiatan.sasaranPeserta.satuanPeserta',
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
            'tanggalPelaksanaanKegiatan.statusWarnaKegiatan',
        ])->whereHas('tanggalPelaksanaanKegiatan', fn ($query) => $query->forSchedulingApi())
            ->findOrFail($id);

        $kegiatan = $event->tanggalPelaksanaanKegiatan;
        $programKerja = $kegiatan->programKerja;

        // 2. Fetch Approvals via PenjadwalanAktivitas
        $pjActivity = PenjadwalanAktivitas::with('approvals.unit')
            ->where('id_program_kerja', $programKerja->id)
            ->first();

        $approvals = collect();
        $units = collect();
        if ($pjActivity) {
            $approvalsList = collect($pjActivity->approvals);
            $approvals = $approvalsList->keyBy(fn($a) => optional($a->unit)->nama_organization ?? 'Unknown')->map(fn($a) => $a->status);
            $units = $approvalsList->pluck('unit.nama_organization')->filter()->values();
        }

        $kategoriId = optional(optional($programKerja)->kategoriOutcome)->id_pj_categories;
        $kategoriName = optional(optional(optional($programKerja)->kategoriOutcome)->penjadwalanKategori)->name;
        $priority = optional(optional(optional($programKerja)->kategoriOutcome)->penjadwalanKategori)->priority;

        if ($priority == 1) {
            $isInsideEffective = false;
        } else {
            $kelasId = request('kelas') ?? request('id_kelas');
            $efektifHelper = new \App\Utils\Penjadwalan\PenjadwalanEfektifHelper([$event->tanggal_mulai], null, $kelasId);
            $jenjangIds = $kegiatan->sasaranPeserta->pluck('id_jenjang')->toArray();
            $isInsideEffective = $efektifHelper->isInsideEffective(
                $event->tanggal_mulai,
                $event->jam_mulai,
                $event->jam_selesai,
                $jenjangIds
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Get project detail successfully',
            'data' => [
                // --- OCCURRENCE DATA ---
                'id' => $event->id,
                'is_active' => $kegiatan->is_active ? (bool) $event->is_active : false,
                'is_parent_active' => (bool) $kegiatan->is_active,
                'tanggalMulai' => $event->tanggal_mulai,
                'tanggalSelesai' => $event->tanggal_selesai,
                'jamMulai' => $event->jam_mulai,
                'jamSelesai' => $event->jam_selesai,
                'hari' => Hari::fromCarbon(Carbon::parse($event->tanggal_mulai))->value ?? null,
                'is_inside_effective' => $isInsideEffective,
                'total_anggaran' => (float) $kegiatan->anggaranProgramKerja->sum('total_budget_line'),

                // --- PARENT TEMPLATE DATA ---
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'is_event_tambahan' => (bool) $kegiatan->is_event_tambahan,
                'rentang_tanggal_mulai' => $kegiatan->tanggal_mulai_kegiatan,
                'rentang_tanggal_selesai' => $kegiatan->tanggal_selesai_kegiatan,
                'frekuensi' => optional($kegiatan->frekuensi)->getLabel(),
                'pelaksanaan_termasuk_hari_weekend' => (bool) $kegiatan->pelaksanaan_termasuk_hari_weekend,
                'created_at' => $kegiatan->created_at?->toIso8601String(),

                'kategori' => $kategoriId,
                'kategoriName' => $kategoriName,

                'programKerja' => $programKerja ? [
                    'id' => $programKerja->id,
                    'nama' => $programKerja->nama_program_kerja,
                    'kode' => $programKerja->kode_program_kerja,
                    'statusApproval' => optional($programKerja->status_approval)->getLabel(),
                ] : null,

                'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
                'units' => $units,

                'kegiatan' => $kegiatan,

                'id_status_warna_kegiatan' => $kegiatan->id_status_warna_kegiatan,
                'status_warna' => $kegiatan->statusWarnaKegiatan ? [
                    'id' => $kegiatan->statusWarnaKegiatan->id,
                    'status' => $kegiatan->statusWarnaKegiatan->status,
                    'kode_hex' => $kegiatan->statusWarnaKegiatan->kode_hex,
                    'makna' => $kegiatan->statusWarnaKegiatan->makna,
                    'masuk_grid' => $kegiatan->statusWarnaKegiatan->masuk_grid,
                    'dihitung_sebagai_hari_terdampak' => $kegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                    'contoh' => $kegiatan->statusWarnaKegiatan->contoh,
                    'cara_baca' => $kegiatan->statusWarnaKegiatan->cara_baca,
                ] : null,
                'statusWarna' => $kegiatan->statusWarnaKegiatan ? [
                    'id' => $kegiatan->statusWarnaKegiatan->id,
                    'status' => $kegiatan->statusWarnaKegiatan->status,
                    'kode_hex' => $kegiatan->statusWarnaKegiatan->kode_hex,
                    'makna' => $kegiatan->statusWarnaKegiatan->makna,
                    'masuk_grid' => $kegiatan->statusWarnaKegiatan->masuk_grid,
                    'dihitung_sebagai_hari_terdampak' => $kegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                    'contoh' => $kegiatan->statusWarnaKegiatan->contoh,
                    'cara_baca' => $kegiatan->statusWarnaKegiatan->cara_baca,
                ] : null,

                'sasaranPeserta' => $kegiatan->sasaranPeserta->map(function ($sasaran) {
                    return [
                        'jumlah_peserta' => $sasaran->jumlah_peserta,
                        'jenjang' => optional($sasaran->jenjang)->jenjang,
                        'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                    ];
                }),

            ],
        ], 200);
    }

    /**
     * EDIT / UPDATE an activity (TanggalPelaksanaanKegiatan)
     *
     * Routes idea:
     * PUT/PATCH /api/projects/{id}
     */
    public function editProject(Request $request, $id)
    {
        // 1. Find occurrence and parent to check boundaries

        $event = TanggalFrekuensiPelaksanaanProject::with('tanggalPelaksanaanKegiatan')->findOrFail($id);

        $kegiatan = $event->tanggalPelaksanaanKegiatan;

        $validated = $request->validate([
            'tanggalMulai' => ['sometimes', 'date'],
            'tanggalSelesai' => ['sometimes', 'date', 'after_or_equal:tanggalMulai'],
            'jamMulai' => ['sometimes', 'nullable', 'date_format:H:i', 'date_format:H:i'],
            'jamSelesai' => ['sometimes', 'nullable', 'after:jamMulai'],
        ]);

        // 2. Boundary Validation against Parent's Rentang Tanggal
        $proposedStart = $validated['tanggalMulai'] ?? $event->tanggal_mulai;
        $proposedEnd = $validated['tanggalSelesai'] ?? $event->tanggal_selesai;

        $parentStart = Carbon::parse($kegiatan->tanggal_mulai_kegiatan)->startOfDay();
        $parentEnd = Carbon::parse($kegiatan->tanggal_selesai_kegiatan)->endOfDay();

        $inputStart = Carbon::parse($proposedStart)->startOfDay();
        $inputEnd = Carbon::parse($proposedEnd)->startOfDay();

        if ($inputStart->lt($parentStart) || $inputEnd->gt($parentEnd)) {
            return response()->json([
                'success' => false,
                'message' => 'Validation Error: Tanggal frekuensi tidak boleh berada di luar rentang tanggal pelaksanaan project (' . $kegiatan->tanggal_mulai_kegiatan . ' s/d ' . $kegiatan->tanggal_selesai_kegiatan . ').',
            ], 422);
        }

        // 3. Apply updates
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

        return response()->json([
            'success' => true,
            'message' => 'Event occurrence updated successfully',
            'data' => [
                'id' => $event->id,
                'tanggalMulai' => $event->tanggal_mulai,
                'tanggalSelesai' => $event->tanggal_selesai,
                'jamMulai' => $event->jam_mulai,
                'jamSelesai' => $event->jam_selesai,
            ],
        ], 200);
    }

    /* ----------------
     |  helper methods
     * ---------------- */

    private function buildBaseQuery(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->load('organization');
        }

        // TARGET THE OCCURRENCE TABLE NOW
        $query = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.kategoriOutcome.penjadwalanKategori',
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalPelaksanaanKegiatan.sasaranPeserta.jenjang',
            'tanggalPelaksanaanKegiatan.sasaranPeserta.satuanPeserta',
            'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
            'tanggalPelaksanaanKegiatan.statusWarnaKegiatan',
        ]);

        $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($request, $user) {
            $q->forSchedulingApi();

            if ($request->has('has_budget') && $request->input('has_budget') !== null && $request->input('has_budget') !== '') {
                $hasBudget = filter_var($request->input('has_budget'), FILTER_VALIDATE_BOOLEAN);
                if ($hasBudget) {
                    $q->whereHas('anggaranProgramKerja');
                }
            }

            if ($request->has('bukan_peserta_didik') && $request->input('bukan_peserta_didik') !== null && $request->input('bukan_peserta_didik') !== '') {
                $bukanPesertaDidik = filter_var($request->input('bukan_peserta_didik'), FILTER_VALIDATE_BOOLEAN);
                if ($bukanPesertaDidik) {
                    $kelasJenjangIds = \App\Models\Kelas::whereNotNull('id_jenjang')->pluck('id_jenjang')->unique()->toArray();
                    $q->whereDoesntHave('sasaranPeserta', function ($sq) use ($kelasJenjangIds) {
                        $sq->whereIn('id_jenjang', $kelasJenjangIds);
                    });
                }
            }

            if ($request->has('kategori') && $request->kategori) {
                $q->whereHas('programKerja.kategoriOutcome', function ($sq) use ($request) {
                    $sq->where('id_pj_categories', $request->kategori);
                });
            }

            $isPendidikan = $user?->defaultOrganization()?->kategori === KategoriOrganization::Pendidikan;
            $hasPersonalPicScope = $user?->hasAnyRole(['PIC', 'PIC_EVENT'])
                && !$user->hasAnyRole([
                    'SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN',
                    'KEPALA_UNIT', 'UNIT', 'PURCHASING',
                ]);
            $hasKelasFilter = $request->has('kelas') && $request->kelas;

            if ($hasKelasFilter) {
                $q->whereHas('sasaranPeserta.jenjang.kelas', function ($sq) use ($request) {
                    $sq->where('id', $request->kelas);
                });
            }

            $bypassAccessControl = $isPendidikan && $hasKelasFilter && !$hasPersonalPicScope;
            FacadesLog::info("bypassAccessControl $isPendidikan - $hasKelasFilter - $bypassAccessControl");

            if (!$bypassAccessControl) {
                QueryUtils::applyAccessControl($q, 'programKerja', withColaboration: !($hasPersonalPicScope && $user->hasRole('PIC')));


                if ($request->has('id_unit') && $request->id_unit) {

                    $q->whereHas('programKerja', function ($sq) use ($request) {
                        $sq->where('id_organization', $request->id_unit);
                        FacadesLog::debug($request->id_unit);
                    });
                }
            }

            if ($request->has('status_approval') && $request->filled('status_approval')) {
                $q->whereHas('programKerja', function ($sq) use ($request) {
                    $sq->where('status_approval', $request->status_approval);
                });
            }

            // Filter / Toggle Status Warna Kegiatan
            if ($request->has('id_status_warna_kegiatan') && $request->input('id_status_warna_kegiatan') !== null && $request->input('id_status_warna_kegiatan') !== '') {
                $statusWarnaIds = $this->parseFilterArray($request->input('id_status_warna_kegiatan'));
                if (!empty($statusWarnaIds)) {
                    $q->whereIn('id_status_warna_kegiatan', $statusWarnaIds);
                }
            } elseif ($request->has('status_warna_id') && $request->input('status_warna_id') !== null && $request->input('status_warna_id') !== '') {
                $statusWarnaIds = $this->parseFilterArray($request->input('status_warna_id'));
                if (!empty($statusWarnaIds)) {
                    $q->whereIn('id_status_warna_kegiatan', $statusWarnaIds);
                }
            }

            if ($request->has('status_warna') && $request->input('status_warna') !== null && $request->input('status_warna') !== '') {
                $statusWarnaNames = $this->parseFilterArray($request->input('status_warna'));
                if (!empty($statusWarnaNames)) {
                    $q->whereHas('statusWarnaKegiatan', function ($sq) use ($statusWarnaNames) {
                        $sq->where(function ($w) use ($statusWarnaNames) {
                            foreach ($statusWarnaNames as $name) {
                                $w->orWhere('status', 'like', '%' . trim($name) . '%');
                            }
                        });
                    });
                }
            }

            if ($request->filled('exclude_id_status_warna')) {
                $excludeIds = $this->parseFilterArray($request->input('exclude_id_status_warna'));
                if (!empty($excludeIds)) {
                    $q->whereNotIn('id_status_warna_kegiatan', $excludeIds);
                }
            }

            if ($request->filled('exclude_status_warna') || $request->filled('hide_status_warna')) {
                $excludeNames = $this->parseFilterArray($request->input('exclude_status_warna') ?? $request->input('hide_status_warna'));
                if (!empty($excludeNames)) {
                    $q->whereDoesntHave('statusWarnaKegiatan', function ($sq) use ($excludeNames) {
                        $sq->where(function ($w) use ($excludeNames) {
                            foreach ($excludeNames as $name) {
                                $w->orWhere('status', 'like', '%' . trim($name) . '%');
                            }
                        });
                    });
                }
            }

            if ($request->has('masuk_grid') && $request->input('masuk_grid') !== null && $request->input('masuk_grid') !== '') {
                $onlyGrid = filter_var($request->input('masuk_grid'), FILTER_VALIDATE_BOOLEAN);
                if ($onlyGrid) {
                    $q->whereHas('statusWarnaKegiatan', function ($sq) {
                        $sq->where('masuk_grid', 'like', 'Ya%');
                    });
                }
            }

            if ($request->has('show_abu_abu') && filter_var($request->input('show_abu_abu'), FILTER_VALIDATE_BOOLEAN) === false) {
                $q->whereDoesntHave('statusWarnaKegiatan', function ($sq) {
                    $sq->where('status', 'like', '%ABU-ABU%');
                });
            }
        });

        // Filter active/nonactive
        if (!$request->has('show_nonactive') || $request->input('show_nonactive') != 1) {
            FacadesLog::info('good');

            $query->where('is_active', 1)
                ->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                    $q->where('is_active', 1);
                });
        }

        // Include each occurrence that overlaps the requested range, including its boundaries.
        if ($request->has('start_date')) {
            $query->whereNotNull('tanggal_mulai')
                ->where('tanggal_selesai', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('tanggal_mulai', '<=', $request->end_date);
        }

        return $query;
    }

    private function mapEvents($events, Request $request, $unitName = null)
    {
        // PRE-LOAD APPROVALS TO PREVENT N+1
        // We get all unique Program Kerja IDs from the returned events
        $programKerjaIds = $events->pluck('tanggalPelaksanaanKegiatan.id_program_kerja')->filter()->unique();

        // Fetch their paired PenjadwalanAktivitas and Approvals in one query
        $pjActivities = PenjadwalanAktivitas::with('approvals.unit')
            ->whereIn('id_program_kerja', $programKerjaIds)
            ->get()
            ->keyBy('id_program_kerja');

        $kelasId = $request->input('kelas') ?? $request->input('id_kelas');
        $allDates = $events->pluck('tanggal_mulai')->unique()->toArray();
        $efektifHelper = new \App\Utils\Penjadwalan\PenjadwalanEfektifHelper($allDates, null, $kelasId);

        return $events->map(function ($event) use ($unitName, $pjActivities, $efektifHelper) {
            $kegiatan = $event->tanggalPelaksanaanKegiatan;
            $programKerja = optional($kegiatan)->programKerja;

            if (! $kegiatan || ! $programKerja) {
                return null;
            }

            $date = Carbon::parse($event->tanggal_mulai);

            // Extract pre-loaded Approvals
            $pjActivity = $pjActivities->get($programKerja->id);
            $approvals = collect();
            $units = collect();

            if ($pjActivity) {
                $approvalsList = collect($pjActivity->approvals);
                $approvals = $approvalsList->keyBy(fn($a) => optional($a->unit)->nama_organization ?? 'Unknown')->map(fn($a) => $a->status);
                $units = $approvalsList->pluck('unit.nama_organization')->filter()->values();
            }

            $kategoriId = optional(optional($programKerja)->kategoriOutcome)->id_pj_categories;
            $kategoriName = optional(optional(optional($programKerja)->kategoriOutcome)->penjadwalanKategori)->name;
            $priority = optional(optional(optional($programKerja)->kategoriOutcome)->penjadwalanKategori)->priority;

            if ($priority == 1) {
                $isInsideEffective = false;
            } else {
                $jenjangIds = $kegiatan->sasaranPeserta->pluck('id_jenjang')->toArray();
                $isInsideEffective = $efektifHelper->isInsideEffective(
                    $event->tanggal_mulai,
                    $event->jam_mulai,
                    $event->jam_selesai,
                    $jenjangIds
                );
            }

            return [
                // OCCURRENCE LEVEL
                'id' => $event->id,
                'unique_id' => $event->id . '_' . $date->format('Ymd'),
                'is_active' => $kegiatan->is_active ? (bool) $event->is_active : false,
                'is_parent_active' => (bool) $kegiatan->is_active,
                'tanggalMulai' => $event->tanggal_mulai,
                'tanggalSelesai' => $event->tanggal_selesai,
                'jamMulai' => $event->jam_mulai,
                'jamSelesai' => $event->jam_selesai,
                'hari' => Hari::fromCarbon($date)->value ?? null,
                'is_inside_effective' => $isInsideEffective,
                'total_anggaran' => (float) $kegiatan->anggaranProgramKerja->sum('total_budget_line'),

                // PARENT TEMPLATE LEVEL
                'nama' => $kegiatan->nama_kegiatan,
                'is_event_tambahan' => (bool) $kegiatan->is_event_tambahan,
                'rentangTanggalMulai' => $kegiatan->tanggal_mulai_kegiatan,
                'rentangTanggalSelesai' => $kegiatan->tanggal_selesai_kegiatan,
                'kategori' => $kategoriId,
                'kategoriName' => $kategoriName,
                'createdAt' => $kegiatan->created_at ? $kegiatan->created_at->toIso8601String() : null,
                'unit' => $unitName ?? optional($programKerja->organization)->nama_organization,
                'frekuensi' => optional($kegiatan->frekuensi)->getLabel(),

                'programKerja' => [
                    'id' => $programKerja->id,
                    'nama' => $programKerja->nama_program_kerja,
                    'kode' => $programKerja->kode_program_kerja,
                    'statusApproval' => optional($programKerja->status_approval)->value,
                    'statusApprovalLabel' => optional($programKerja->status_approval)->getLabel(),
                ],

                'kegiatan' => $kegiatan,

                // Status Warna Kegiatan
                'id_status_warna_kegiatan' => $kegiatan->id_status_warna_kegiatan,
                'status_warna' => $kegiatan->statusWarnaKegiatan ? [
                    'id' => $kegiatan->statusWarnaKegiatan->id,
                    'status' => $kegiatan->statusWarnaKegiatan->status,
                    'kode_hex' => $kegiatan->statusWarnaKegiatan->kode_hex,
                    'makna' => $kegiatan->statusWarnaKegiatan->makna,
                    'masuk_grid' => $kegiatan->statusWarnaKegiatan->masuk_grid,
                    'dihitung_sebagai_hari_terdampak' => $kegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                    'contoh' => $kegiatan->statusWarnaKegiatan->contoh,
                    'cara_baca' => $kegiatan->statusWarnaKegiatan->cara_baca,
                ] : null,
                'statusWarna' => $kegiatan->statusWarnaKegiatan ? [
                    'id' => $kegiatan->statusWarnaKegiatan->id,
                    'status' => $kegiatan->statusWarnaKegiatan->status,
                    'kode_hex' => $kegiatan->statusWarnaKegiatan->kode_hex,
                    'makna' => $kegiatan->statusWarnaKegiatan->makna,
                    'masuk_grid' => $kegiatan->statusWarnaKegiatan->masuk_grid,
                    'dihitung_sebagai_hari_terdampak' => $kegiatan->statusWarnaKegiatan->dihitung_sebagai_hari_terdampak,
                    'contoh' => $kegiatan->statusWarnaKegiatan->contoh,
                    'cara_baca' => $kegiatan->statusWarnaKegiatan->cara_baca,
                ] : null,

                'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
                'units' => $units,

                'sasaranPeserta' => $kegiatan->sasaranPeserta->map(function ($sasaran) {
                    return [
                        'jumlah_peserta' => $sasaran->jumlah_peserta,
                        'jenjang' => optional($sasaran->jenjang)->jenjang,
                        'satuan_peserta' => optional($sasaran->satuanPeserta)->satuan_peserta,
                    ];
                }),

            ];
        })->filter()->values();
    }

    public function toggleActiveOccurrence($id)
    {
        $event = TanggalFrekuensiPelaksanaanProject::findOrFail($id);
        $event->is_active = !$event->is_active;
        $event->save();

        return response()->json([
            'success' => true,
            'message' => 'Project occurrence active status toggled',
            'data' => [
                'id' => $event->id,
                'is_active' => $event->is_active
            ]
        ], 200);
    }

    public function toggleActiveParent($id)
    {
        $parent = TanggalPelaksanaanKegiatan::findOrFail($id);
        $parent->is_active = !$parent->is_active;
        $parent->save();

        return response()->json([
            'success' => true,
            'message' => 'Project parent event active status toggled',
            'data' => [
                'id' => $parent->id,
                'is_active' => $parent->is_active
            ]
        ], 200);
    }

    private function parseFilterArray($value): array
    {
        if (is_array($value)) {
            return array_filter($value, fn($v) => $v !== null && $v !== '');
        }
        if (is_string($value) && str_contains($value, ',')) {
            return array_filter(array_map('trim', explode(',', $value)), fn($v) => $v !== '');
        }
        if ($value !== null && $value !== '') {
            return [trim((string) $value)];
        }
        return [];
    }
}
