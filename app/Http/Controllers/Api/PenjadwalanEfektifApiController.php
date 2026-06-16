<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\JamIstirahatEfektifKelas;
use App\Models\JamPelajaranEfektifKelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Utils\Penjadwalan\GenerateStudyScheduleUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PenjadwalanEfektifApiController extends Controller
{
    public function getPenjadwalanEfektif(Request $request)
    {
        $user = $request->user();
        if ($user && $user->hasRole('PIC') && !$user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            return response()->json([
                'success' => true,
                'message' => 'Data penjadwalan berhasil diambil.',
                'data' => [],
            ], 200);
        }

        // Eager load relationships to prevent N+1 query problems
        $query = PenjadwalanEfektif::with(['organization', 'kategoriPenjadwalan', 'kelas']);

        // --- FILTERS ---
        if ($request->filled('nama')) {
            $query->where('nama', 'like', '%'.$request->nama.'%');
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

        // Execute the query to get all matching records
        $penjadwalan = $query->get();

        Log::debug($penjadwalan);

        // Standardized frontend-friendly response
        return response()->json([
            'success' => true,
            'message' => 'Data penjadwalan berhasil diambil.',
            'data' => $penjadwalan,
        ], 200);
    }

    public function getPenjadwalanEfektifKelas(Request $request)
    {
        $user = $request->user();
        if ($user && $user->hasRole('PIC') && !$user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            return response()->json([
                'success' => true,
                'message' => 'Data jadwal harian berhasil diambil.',
                'data' => [],
            ], 200);
        }

        $cacheVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $userId = $user ? $user->id : 0;
        $queryParams = md5(json_encode($request->all()));
        $cacheKey = "kelas_schedules:{$cacheVersion}:user_{$userId}:q_{$queryParams}";

        $jadwalHarian = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request) {
            $query = PenjadwalanEfektifKelas::with([
                'penjadwalanEfektif.kelas',
                'penjadwalanKelas',
                'jamPelajaranEfektifKelas',
                'jamIstirahatEfektifKelas',
                'penjadwalanEfektif.kategoriPenjadwalan',
                'penjadwalanEfektif.organization',
            ]);

            // --- FILTERS ---

            if ($request->has('status') && $request->status !== null) {
                $query->where('status', $request->status);
            } elseif (!$request->has('show_nonactive') || $request->input('show_nonactive') != 1) {
                $query->where('status', 1);
            }

            // Filter by Unit (Organization) - exists on the parent PenjadwalanEfektif
            if ($request->filled('id_unit')) {
                $query->whereHas('penjadwalanEfektif', function ($q) use ($request) {
                    $q->where('id_unit', $request->id_unit);
                });
            }

            // Filter by Kelas - exists on the parent PenjadwalanEfektif
            if ($request->filled('id_kelas')) {
                $query->whereHas('penjadwalanEfektif', function ($q) use ($request) {
                    $q->where('id_kelas', $request->id_kelas);
                });
            }

            // Filter by specific Date (Tanggal Mulai)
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

    public function updatePenjadwalanEfektifKelas($id, Request $request)
    {
        // ... (Eager load istirahat agar bisa dipakai untuk fallback perhitungan)
        $jadwal = PenjadwalanEfektifKelas::with('jamIstirahatEfektifKelas')->find($id);

        if (! $jadwal) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak ditemukan.',
            ], 404);
        }

        // Validate incoming request
        $validatedData = $request->validate([
            'status' => 'sometimes|in:0,1',
            'jam_mulai_sekolah' => 'sometimes|date_format:H:i:s,H:i',
            'jam_selesai_sekolah' => 'sometimes|date_format:H:i:s,H:i',
            'jam_efektif_mulai_pembelajaran' => 'sometimes|date_format:H:i:s,H:i',
            'jam_efektif_selesai_pembelajaran' => 'sometimes|date_format:H:i:s,H:i',
            'durasi_jp' => 'sometimes|integer|min:1',

            // Accept arrays for nested relations
            'istirahat' => 'sometimes|array',
            'istirahat.*.jam_mulai' => 'required_with:istirahat|date_format:H:i:s,H:i',
            'istirahat.*.jam_selesai' => 'required_with:istirahat|date_format:H:i:s,H:i',

            'pelajaran' => 'sometimes|array',
            'pelajaran.*.jam_mulai' => 'required_with:pelajaran|date_format:H:i:s,H:i',
            'pelajaran.*.jam_selesai' => 'required_with:pelajaran|date_format:H:i:s,H:i',
        ]);

        DB::beginTransaction();

        try {
            // 1. Update main record
            $jadwal->update($request->only([
                'status',
                'jam_mulai_sekolah',
                'jam_selesai_sekolah',
                'jam_efektif_mulai_pembelajaran',
                'jam_efektif_selesai_pembelajaran',
                'durasi_jp',
            ]));

            // 2. Sync Istirahat (Breaks)
            if ($request->has('istirahat')) {
                // Delete old ones
                $jadwal->jamIstirahatEfektifKelas()->delete();

                // Insert new ones
                $istirahatData = collect($request->istirahat)->map(function ($item) use ($jadwal) {
                    return [
                        'id_penjadwalan_efektif_kelas' => $jadwal->id,
                        'jam_mulai' => $item['jam_mulai'],
                        'jam_selesai' => $item['jam_selesai'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();

                JamIstirahatEfektifKelas::insert($istirahatData);
            }

            // 3. GENERATE OR SYNC PELAJARAN (LESSONS)

            // Delete old lesson periods first
            $jadwal->jamPelajaranEfektifKelas()->delete();
            $pelajaranDataToInsert = [];

            // Case A: Frontend sent explicit manual overrides for lessons
            if ($request->has('pelajaran') && ! empty($request->pelajaran)) {
                $pelajaranDataToInsert = $request->pelajaran;
            }
            // Case B: Auto-generate lessons using the Utils class
            else {
                $start = $jadwal->jam_efektif_mulai_pembelajaran;
                $end = $jadwal->jam_efektif_selesai_pembelajaran;
                $durasi = (float) $jadwal->durasi_jp;

                // Tentukan breaks: ambil dari request jika ada update, jika tidak ambil dari DB
                $breaksForCalculation = $request->has('istirahat')
                    ? $request->istirahat
                    : $jadwal->jamIstirahatEfektifKelas->map(fn ($b) => [
                        'jam_mulai' => $b->jam_mulai,
                        'jam_selesai' => $b->jam_selesai,
                    ])->toArray();

                $pelajaranDataToInsert = GenerateStudyScheduleUtils::generateSchedulesList($start, $end, $durasi, $breaksForCalculation);
            }

            // Insert the lessons (either manual override or auto-generated)
            if (! empty($pelajaranDataToInsert)) {
                $pelajaranData = collect($pelajaranDataToInsert)->map(function ($item) use ($jadwal) {
                    return [
                        'id_penjadwalan_efektif_kelas' => $jadwal->id,
                        'jam_mulai' => $item['jam_mulai'],
                        'jam_selesai' => $item['jam_selesai'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();

                JamPelajaranEfektifKelas::insert($pelajaranData);
            }

            DB::commit();

            // Return fresh data
            $jadwal->refresh()->load(['jamPelajaranEfektifKelas', 'jamIstirahatEfektifKelas']);

            return response()->json([
                'success' => true,
                'message' => 'Jadwal harian berhasil diperbarui.',
                'data' => $jadwal,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Update PenjadwalanEfektifKelas Error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan jadwal.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
