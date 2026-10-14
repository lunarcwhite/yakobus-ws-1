<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusApproval;
use App\Enums\KategoriOrganization;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPenjadwalanEvent;
use App\Models\JamIstirahatEfektifKelas;
use App\Models\JamPelajaranEfektifKelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
use App\Models\PenjadwalanKelas;
use App\Slug\PicProject;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use App\Utils\ScheduleConflict\ScheduleConflictChecker;
use App\Utils\Penjadwalan\GenerateStudyScheduleUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PenjadwalanPublicApiController extends Controller
{
    // --- PenjadwalanApiController methods (Public versions) ---

    public function getActivities(Request $request)
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getActivitiesCacheVersion();
        $scheduleCacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "activities_list_public:{$cacheVersion}:{$scheduleCacheVersion}:q_{$queryParams}";

        $mapped = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request) {
            $kelas = $request->has('id_kelas') ? Kelas::find($request->input('id_kelas')) : null;

            $withRelations = [
                'penjadwalanAktivitas.kategori',
                'penjadwalanAktivitas.unit',
                'penjadwalanAktivitas.organisasi',
                'penjadwalanAktivitas.tanggalPelaksanaanKegiatan.statusWarnaKegiatan',
                'penjadwalanAktivitas.approvals.unit',
            ];

            if ($kelas) {
                $withRelations['penjadwalanAktivitas.sasaranPesertaEvent'] = function ($q) use ($kelas) {
                    $q->where('id_jenjang', $kelas->id_jenjang)
                        ->with(['jenjang', 'satuanPeserta']);
                };
            } else {
                $withRelations[] = 'penjadwalanAktivitas.sasaranPesertaEvent.jenjang';
                $withRelations[] = 'penjadwalanAktivitas.sasaranPesertaEvent.satuanPeserta';
            }

            $query = TanggalFrekuensiPenjadwalanEvent::with($withRelations);

            $query->whereHas('penjadwalanAktivitas', function ($q) use ($request, $kelas) {
                if ($request->has('id_unit') && $request->id_unit) {
                    $q->where('created_by', $request->id_unit);
                }

                if ($request->has('kategori') && $request->kategori) {
                    $q->where('kategori', $request->kategori);
                }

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

                $isPendidikan = $request->input('kategori_organization') === KategoriOrganization::Pendidikan;
                $orgIdParam = $request->input('id_organization');
                if ($orgIdParam && !$isPendidikan) {
                    $org = Organization::find($orgIdParam);
                    if ($org && $org->kategori === KategoriOrganization::Pendidikan) {
                        $isPendidikan = true;
                    }
                }

                $hasKelasFilter = $kelas !== null;
                $bypassAccessControl = $isPendidikan && $hasKelasFilter;

                $isSuperUser = in_array($request->input('role'), ['PLH', 'SUPER_ADMIN']);

                if (!$isSuperUser && !$bypassAccessControl) {
                    if ($request->has('id_organization') || $request->has('role')) {
                        $q->where(function ($queryGroup) use ($request) {
                            $orgIds = [];
                            $orgId = $request->input('id_organization');
                            if ($orgId) {
                                $orgIds[] = $orgId;
                            }

                            $role = $request->input('role');
                            $targetUserId = $request->input('user_id');
                            if ($role === 'PIC' && $targetUserId) {
                                $picOrgIds = ProgramKerja::whereHas('aktor', function ($sq) use ($targetUserId) {
                                    $sq->whereHas('employee', fn($e) => $e->where('user_id', $targetUserId))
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
                }

                if ($hasKelasFilter) {
                    $q->whereHas('sasaranPesertaEvent', function ($sq) use ($kelas) {
                        $sq->where('id_jenjang', $kelas->id_jenjang);
                    });
                }

                $q->whereNull('id_program_kerja');
            });

            if (!$request->has('show_nonactive') || $request->input('show_nonactive') != 1) {
                $query->where('is_active', 1)
                    ->whereHas('penjadwalanAktivitas', function ($q) {
                        $q->where('is_active', 1);
                    });
            }

            if ($request->has('start_date') && $request->has('end_date')) {
                $query->whereBetween('tanggal_mulai', [$request->start_date, $request->end_date]);
            } elseif ($request->has('start_date')) {
                $query->where('tanggal_mulai', '>=', $request->start_date);
            } elseif ($request->has('end_date')) {
                $query->where('tanggal_mulai', '<=', $request->end_date);
            }

            $events = $query->orderBy('tanggal_mulai', 'desc')->get();

            $kelasId = $request->input('id_kelas') ?? $request->input('kelas');
            $allDates = $events->pluck('tanggal_mulai')->unique()->toArray();
            $efektifHelper = new \App\Utils\Penjadwalan\PenjadwalanEfektifHelper($allDates, null, $kelasId);

            return $events->map(function ($event) use ($efektifHelper) {
                $activity = $event->penjadwalanAktivitas;

                if (! $activity) {
                    return null;
                }

                $date = Carbon::parse($event->tanggal_mulai);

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
            })->filter()->values();
        });

        return response()->json([
            'success' => true,
            'message' => 'Get activities successfully',
            'data' => $mapped,
        ], 200);
    }

    public function getActivitiesByUnit(Request $request, $unitName)
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getActivitiesCacheVersion();
        $scheduleCacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "activities_unit_public:{$cacheVersion}:{$scheduleCacheVersion}:unit_{$unitName}:q_{$queryParams}";

        $mapped = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request, $unitName) {
            $unit = Organization::where('nama_organization', $unitName)->firstOrFail();

            $query = PenjadwalanAktivitas::with([
                'kategori',
                'unit',
                'organisasi',
                'biWeeklyDatesEvent',
                'programKerja',
                'sasaranPesertaEvent',
            ]);

            if ($request->has('id_kelas')) {
                $kelas = Kelas::find($request->input('id_kelas'));

                if ($kelas) {
                    $query->whereHas('sasaranPesertaEvent', function ($q) use ($kelas) {
                        $q->where('id_jenjang', $kelas->id_jenjang);
                    });

                    $query->with(['sasaranPesertaEvent' => function ($q) use ($kelas) {
                        $q->where('id_jenjang', $kelas->id_jenjang)
                            ->with(['jenjang', 'satuanPeserta']);
                    }]);
                }
            }

            $query->where(function ($q) use ($unit) {
                $q->where('created_by', $unit->id)->orWhereHas('organisasi', function ($subQ) use ($unit) {
                    $subQ->where('id_organization', $unit->id);
                });
            });

            if (!$request->has('show_nonactive') || $request->input('show_nonactive') != 1) {
                $query->where('is_active', 1);
            }

            if ($request->has('start_date') && $request->has('end_date')) {
                $query->where(function ($q) use ($request) {
                    $q->where('tanggal_mulai', '<=', $request->end_date)->where('tanggal_selesai', '>=', $request->start_date);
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

            return $activities->flatMap(function ($activity) use ($request, $efektifHelper) {
                $startDate = Carbon::parse($activity->tanggal_mulai);
                $endDate = Carbon::parse($activity->tanggal_selesai);
                $includeWeekend = (bool) $activity->pelaksanaan_termasuk_hari_weekend;

                $reqStart = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : $startDate->copy();
                $reqEnd = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : $endDate->copy();

                $loopStart = $startDate->copy()->max($reqStart);
                $loopEnd = $endDate->copy()->min($reqEnd);

                if ($loopStart->gt($loopEnd)) {
                    return [];
                }

                $datesToProcess = [];
                $freq = $activity->frekuensi;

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
                } elseif ($freq === StatusFrekuensi::Harian) {
                    $curr = $loopStart->copy();
                    while ($curr->lte($loopEnd)) {
                        if ($curr->isWeekend() && ! $includeWeekend) {
                            $curr->addDay();
                            continue;
                        }
                        $datesToProcess[] = $curr->copy();
                        $curr->addDay();
                    }
                } elseif ($freq === StatusFrekuensi::Mingguan) {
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
                } elseif ($freq === StatusFrekuensi::Bulanan) {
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

                $approvals = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
                    ->with('unit')
                    ->get()
                    ->keyBy(fn($a) => optional($a->unit)->nama_organization ?? 'Unknown')
                    ->map(fn($a) => $a->status);

                $units = PenjadwalanAktivitasApproval::where('activity_id', $activity->id)
                    ->with('unit')
                    ->get()
                    ->pluck('unit.nama_organization')
                    ->filter()
                    ->values();

                return collect($datesToProcess)->map(function ($date) use ($activity, $approvals, $units, $efektifHelper) {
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
                        'tanggalMulai' => $date->format('Y-m-d'),
                        'tanggalSelesai' => $date->format('Y-m-d'),
                        'jamMulai' => $activity->jam_mulai,
                        'jamSelesai' => $activity->jam_selesai,
                        'is_inside_effective' => $isInsideEffective,
                        'createdBy' => optional($activity->unit)->nama_organization,
                        'createdAt' => $activity->created_at ? $activity->created_at->toIso8601String() : null,
                        'hari' => Hari::fromCarbon($date)->value,
                        'frekuensi' => $activity->frekuensi->getLabel(),
                        'approvals' => $approvals->isEmpty() ? (object) [] : $approvals,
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

        return response()->json([
            'success' => true,
            'message' => 'Get activities by unit successfully',
            'data' => $mapped->values(),
        ], 200);
    }

    public function getActivity($id)
    {
        $event = TanggalFrekuensiPenjadwalanEvent::with([
            'penjadwalanAktivitas.kategori',
            'penjadwalanAktivitas.unit',
            'penjadwalanAktivitas.organisasi',
            'penjadwalanAktivitas.tanggalPelaksanaanKegiatan.statusWarnaKegiatan',
            'penjadwalanAktivitas.sasaranPesertaEvent.jenjang',
            'penjadwalanAktivitas.sasaranPesertaEvent.satuanPeserta',
        ])->findOrFail($id);

        $activity = $event->penjadwalanAktivitas;
        $date = Carbon::parse($event->tanggal_mulai);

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

        $mapped = [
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

    // --- PenjadwalanEfektifApiController methods (Public versions) ---

    public function getPenjadwalanEfektif(Request $request)
    {
        $role = $request->input('role');
        if ($role === 'PIC') {
            return response()->json([
                'success' => true,
                'message' => 'Data penjadwalan berhasil diambil.',
                'data' => [],
            ], 200);
        }

        $query = PenjadwalanEfektif::with(['organization', 'kategoriPenjadwalan', 'kelas']);

        if ($request->filled('nama')) {
            $query->where('nama', 'like', '%' . $request->nama . '%');
        }

        if ($request->filled('id_unit')) {
            $query->where('id_unit', $request->id_unit);
        }

        if ($request->filled('id_kelas')) {
            $query->where('id_kelas', $request->id_kelas);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_mulai', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_selesai', '<=', $request->tanggal_selesai);
        }

        $penjadwalan = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Data penjadwalan berhasil diambil.',
            'data' => $penjadwalan,
        ], 200);
    }

    public function getPenjadwalanEfektifKelas(Request $request)
    {
        $role = $request->input('role');
        if ($role === 'PIC') {
            return response()->json([
                'success' => true,
                'message' => 'Data jadwal harian berhasil diambil.',
                'data' => [],
            ], 200);
        }

        $cacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "kelas_schedules_public:{$cacheVersion}:q_{$queryParams}";

        $jadwalHarian = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request) {
            $query = PenjadwalanEfektifKelas::with([
                'penjadwalanEfektif.kelas',
                'penjadwalanKelas',
                'jamPelajaranEfektifKelas',
                'jamIstirahatEfektifKelas',
                'penjadwalanEfektif.kategoriPenjadwalan',
                'penjadwalanEfektif.organization',
            ]);

            if ($request->has('status') && $request->status !== null) {
                $query->where('status', $request->status);
            } elseif (!$request->has('show_nonactive') || $request->input('show_nonactive') != 1) {
                $query->where('status', 1);
            }

            if ($request->filled('id_unit')) {
                $query->whereHas('penjadwalanEfektif', function ($q) use ($request) {
                    $q->where('id_unit', $request->id_unit);
                });
            }

            if ($request->filled('id_kelas')) {
                $query->whereHas('penjadwalanEfektif', function ($q) use ($request) {
                    $q->where('id_kelas', $request->id_kelas);
                });
            }

            if ($request->filled('tanggal')) {
                $query->whereHas('penjadwalanEfektif', function ($q) use ($request) {
                    $q->whereDate('tanggal_mulai', $request->tanggal);
                });
            }

            return $query->get();
        });

        return response()->json([
            'success' => true,
            'message' => 'Data jadwal harian berhasil diambil.',
            'data' => $jadwalHarian,
        ], 200);
    }

    public function getPenjadwalanEfektifKelasOne($id)
    {
        $jadwal = PenjadwalanEfektifKelas::with([
            'penjadwalanEfektif.kelas',
            'penjadwalanKelas',
            'jamPelajaranEfektifKelas',
            'jamIstirahatEfektifKelas',
        ])->find($id);

        if (! $jadwal) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail jadwal berhasil diambil.',
            'data' => $jadwal,
        ], 200);
    }

    // --- PenjadwalanGlobalApiController methods (Public versions) ---

    public function getCategories()
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
        $cacheKey = "penjadwalan_global:categories:{$cacheVersion}";

        $data = \App\Utils\Cache\CacheStd::remember($cacheKey, function () {
            $categories = PenjadwalanKategori::orderBy('priority', 'asc')->get();
            return $categories->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'color' => $cat->color,
                    'priority' => $cat->priority,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'message' => 'Get categories successfully',
            'data' => $data,
        ], 200);
    }

    public function getKelas(Request $request)
    {
        try {
            $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
            $queryParams = md5(json_encode($request->all()));
            $cacheKey = "penjadwalan_global:kelas:{$cacheVersion}:q_{$queryParams}";

            $kelas = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request) {
                return Kelas::with(['organization', 'jenjang'])
                    ->when($request->has('id_organization'), function ($query) use ($request) {
                        $query->where('id_organization', $request->input('id_organization'));
                    })
                    ->get();
            });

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

    public function getConflictedCount(Request $request)
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion() . '_' 
            . \App\Utils\Cache\CacheStd::getProjectsCacheVersion() . '_' 
            . \App\Utils\Cache\CacheStd::getActivitiesCacheVersion();
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "penjadwalan_global:conflicted_count:{$cacheVersion}:q_{$queryParams}";

        $data = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request) {
            $isSuperUser = in_array($request->input('role'), ['SUPER_ADMIN', 'PLH']);
            $userOrgId = $request->input('id_organization');

            $year = $request->year;
            $startDate = $request->start_date;
            $endDate = $request->end_date;
            $kategori = $request->kategori;

            $units = Organization::yangDitampilkan()->get();
            $engine = app(ConflictMatrixEngine::class);

            $engine->eventQueryModifier = function ($query) use (
                $year,
                $startDate,
                $endDate,
                $kategori
            ) {
                if ($year) {
                    $query->where(function ($q) use ($year) {
                        $q->whereYear('tanggal_mulai_kegiatan', '<=', $year)
                            ->whereYear('tanggal_selesai_kegiatan', '>=', $year);
                    });
                }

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

                if ($kategori) {
                    $query->whereHas('programKerja', function ($q) use ($kategori) {
                        $q->where('kategori', $kategori);
                    });
                }
            };

            $conflictedActivityIds = [];
            $conflictedFoundationIds = [];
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
                    $totalConflicts += count($rows);
                }
            }

            return [
                'year' => $year ?? 'all',
                'total_conflicts' => $totalConflicts,
                'breakdown' => [
                    'activities' => $totalConflicts,
                    'foundation_days' => 0,
                ],
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Conflicted entities count retrieved successfully',
            'data' => $data,
        ], 200);
    }

    public function getHolidays()
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
        $cacheKey = "penjadwalan_global:holidays:{$cacheVersion}";

        $data = \App\Utils\Cache\CacheStd::remember($cacheKey, function () {
            $holidays = PenjadwalanHariLibur::orderBy('start_date', 'asc')->get();

            return $holidays->map(function ($holiday) {
                return [
                    'id' => (string) $holiday->id,
                    'name' => $holiday->name,
                    'startDate' => $holiday->start_date,
                    'endDate' => $holiday->end_date,
                    'description' => $holiday->description,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'message' => 'Get holidays successfully',
            'data' => $data,
        ], 200);
    }

    public function getFoundationDays()
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
        $cacheKey = "penjadwalan_global:foundation_days:{$cacheVersion}";

        $data = \App\Utils\Cache\CacheStd::remember($cacheKey, function () {
            $foundationDays = PenjadwalanHariPondasi::orderBy('start_date', 'asc')->get();

            return $foundationDays->map(function ($item) {
                return [
                    'id' => (string) $item->id,
                    'name' => $item->name,
                    'startDate' => $item->start_date,
                    'endDate' => $item->end_date,
                    'description' => $item->description,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'message' => 'Get foundation days successfully',
            'data' => $data,
        ], 200);
    }

    public function getUnits()
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
        $cacheKey = "penjadwalan_global:units:{$cacheVersion}";

        $data = \App\Utils\Cache\CacheStd::remember($cacheKey, function () {
            $units = Organization::yangPerluDitampilkan()->get();

            return $units->map(function ($unit) {
                return [
                    'id' => $unit->id,
                    'name' => $unit->nama_organization,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'message' => 'Get units successfully',
            'data' => $data,
        ], 200);
    }

    public function getStatusApprovals()
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
        $cacheKey = "penjadwalan_global:status_approvals:{$cacheVersion}";

        $data = \App\Utils\Cache\CacheStd::remember($cacheKey, function () {
            $statuses = StatusApproval::cases();

            return collect($statuses)->map(function ($status) {
                return [
                    'id' => $status->value,
                    'name' => $status->getLabel(),
                ];
            });
        });

        return response()->json([
            'success' => true,
            'message' => 'Get status approvals successfully',
            'data' => $data,
        ], 200);
    }

    // --- PenjadwalanKelasApiController methods (Public versions) ---

    public function getPenjadwalanKelas(Request $request)
    {
        $query = PenjadwalanKelas::with([
            'kelas.organization',
            'kelas.jenjang',
            'jamIstirahat',
            'jamPelajaran',
        ]);

        if ($request->has('unit_name') && $request->unit_name) {
            $unitName = $request->unit_name;
            $query->whereHas('kelas.organization', function ($q) use ($unitName) {
                $q->where('nama_organization', $unitName);
            });
        } else {
            $isSuperUser = in_array($request->input('role'), ['PLH', 'SUPER_ADMIN']);
            if (!$isSuperUser) {
                if ($request->has('id_organization') || $request->has('role')) {
                    $orgIds = [];
                    if ($request->filled('id_organization')) {
                        $orgIds[] = $request->input('id_organization');
                    }
                    $role = $request->input('role');
                    $targetUserId = $request->input('user_id');
                    if ($role === 'PIC' && $targetUserId) {
                        $picOrgIds = ProgramKerja::whereHas('aktor', function ($sq) use ($targetUserId) {
                            $sq->whereHas('employee', fn($e) => $e->where('user_id', $targetUserId))
                                ->where('id_peran', PicProject::getId());
                        })->pluck('id_organization')->toArray();
                        $orgIds = array_merge($orgIds, $picOrgIds);
                    }

                    if (!empty($orgIds)) {
                        $query->whereHas('kelas', function ($q) use ($orgIds) {
                            $q->whereIn('id_organization', array_unique($orgIds));
                        });
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                }
            }
        }

        if ($request->has('kelas_id') && $request->kelas_id) {
            $query->where('id_kelas', $request->kelas_id);
        }

        $schedules = $query->get()->sortBy(function ($jadwal) {
            return optional($jadwal->kelas)->nama_kelas . '-' . $jadwal->nama_hari;
        });

        $mapped = $schedules->map(function ($jadwal) {
            $istirahat = $jadwal->jamIstirahat->map(function ($break) {
                return [
                    'id' => (string) $break->id,
                    'mulai' => $break->jam_mulai,
                    'selesai' => $break->jam_selesai,
                ];
            })->values()->toArray();

            $pelajaran = $jadwal->jamPelajaran->map(function ($lesson) {
                return [
                    'id' => (string) $lesson->id,
                    'mulai' => $lesson->jam_mulai,
                    'selesai' => $lesson->jam_selesai,
                ];
            })->values()->toArray();

            $kelasDetail = $jadwal->kelas ? [
                'id' => (string) $jadwal->kelas->id,
                'nama' => $jadwal->kelas->nama_kelas,
                'durasiPerJp' => (int) $jadwal->kelas->durasi_per_jp,
                'jumlahJpPerMinggu' => (int) $jadwal->kelas->jumlah_jp_per_minggu,
                'unit' => optional($jadwal->kelas->organization)->nama_organization,
                'jenjang' => optional($jadwal->kelas->jenjang)->nama_jenjang,
            ] : null;

            return [
                'id' => (string) $jadwal->id,
                'hari' => $jadwal->nama_hari,
                'waktuSekolah' => [
                    'mulai' => $jadwal->jam_mulai_sekolah,
                    'selesai' => $jadwal->jam_selesai_sekolah,
                ],
                'waktuPembelajaran' => [
                    'mulai' => $jadwal->jam_efektif_mulai_pembelajaran,
                    'selesai' => $jadwal->jam_efektif_selesai_pembelajaran,
                ],
                'istirahat' => $istirahat,
                'pelajaran' => $pelajaran,
                'kelas' => $kelasDetail,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Get class schedules successfully',
            'data' => $mapped->values(),
        ], 200);
    }

    public function showPenjadwalanKelas($id)
    {
        $penjadwalan = PenjadwalanKelas::with(['jamIstirahat', 'jamPelajaran', 'kelas'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Get class schedule successfully',
            'data' => [
                'id' => (string) $penjadwalan->id,
                'hari' => $penjadwalan->nama_hari,
                'waktuSekolah' => [
                    'mulai' => $penjadwalan->jam_mulai_sekolah,
                    'selesai' => $penjadwalan->jam_selesai_sekolah,
                ],
                'waktuPembelajaran' => [
                    'mulai' => $penjadwalan->jam_efektif_mulai_pembelajaran,
                    'selesai' => $penjadwalan->jam_efektif_selesai_pembelajaran,
                ],
                'istirahat' => $penjadwalan->jamIstirahat->map(function ($break) {
                    return [
                        'id' => (string) $break->id,
                        'mulai' => $break->jam_mulai,
                        'selesai' => $break->jam_selesai,
                    ];
                }),
                'pelajaran' => $penjadwalan->jamPelajaran->map(function ($jp) {
                    return [
                        'id' => (string) $jp->id,
                        'mulai' => $jp->jam_mulai,
                        'selesai' => $jp->jam_selesai,
                    ];
                }),
                'kelas' => $penjadwalan->kelas ? [
                    'id' => (string) $penjadwalan->kelas->id,
                    'nama' => $penjadwalan->kelas->nama_kelas,
                    'durasiPerJp' => $penjadwalan->kelas->durasi_per_jp,
                    'jumlahJpPerMinggu' => $penjadwalan->kelas->jumlah_jp_per_minggu,
                ] : null,
            ],
        ]);
    }

    public function getPenjadwalanEfektifKelasFiltered(Request $request)
    {
        $request->validate([
            'view_type' => 'required|in:weekly,monthly,yearly',
            'date' => 'nullable|date',
            'unit_name' => 'nullable|string',
            'kelas_name' => 'nullable|string',
        ]);

        $viewType = $request->input('view_type');
        $dateParam = $request->input('date', today()->toDateString());
        $carbonDate = Carbon::parse($dateParam);

        if ($viewType === 'weekly') {
            $startDate = $carbonDate->copy()->startOfWeek()->toDateString();
            $endDate = $carbonDate->copy()->endOfWeek()->toDateString();
        } elseif ($viewType === 'monthly') {
            $startDate = $carbonDate->copy()->startOfMonth()->toDateString();
            $endDate = $carbonDate->copy()->endOfMonth()->toDateString();
        } else { // yearly
            $startDate = $carbonDate->copy()->startOfYear()->toDateString();
            $endDate = $carbonDate->copy()->endOfYear()->toDateString();
        }

        $query = PenjadwalanEfektifKelas::with([
            'penjadwalanEfektif.kelas.organization',
            'penjadwalanEfektif.kelas.jenjang',
            'penjadwalanKelas',
            'jamPelajaranEfektifKelas',
            'jamIstirahatEfektifKelas',
            'penjadwalanEfektif.kategoriPenjadwalan',
            'penjadwalanEfektif.organization',
        ]);

        $query->whereHas('penjadwalanEfektif', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('tanggal_mulai', [$startDate, $endDate]);
        });

        if ($request->filled('unit_name')) {
            $query->whereHas('penjadwalanEfektif.organization', function ($q) use ($request) {
                $q->where('nama_organization', $request->unit_name);
            });
        }

        if ($request->filled('kelas_name')) {
            $query->whereHas('penjadwalanEfektif.kelas', function ($q) use ($request) {
                $q->where('nama_kelas', $request->kelas_name);
            });
        }

        $data = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Successfully retrieved penjadwalan efektif kelas.',
            'meta' => [
                'view_type' => $viewType,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'data' => $data,
        ], 200);
    }

    public function getStatusWarnaKegiatan()
    {
        $cacheVersion = \App\Utils\Cache\CacheStd::getPenjadwalanGlobalCacheVersion();
        $cacheKey = "penjadwalan_global:status_warna:{$cacheVersion}";

        $statuses = \App\Utils\Cache\CacheStd::remember($cacheKey, function () {
            return \App\Models\StatusWarnaKegiatan::all();
        });

        return response()->json([
            'success' => true,
            'message' => 'Get status warna kegiatan successfully',
            'data' => $statuses,
        ], 200);
    }
}
