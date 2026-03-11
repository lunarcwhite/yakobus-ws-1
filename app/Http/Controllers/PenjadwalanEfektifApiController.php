<?php

namespace App\Http\Controllers;

use App\Models\JamIstirahatEfektifKelas;
use App\Models\JamPelajaranEfektifKelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PenjadwalanEfektifApiController extends Controller
{
    public function getPenjadwalanEfektif(Request $request)
    {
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
        $query = PenjadwalanEfektifKelas::with([
            'penjadwalanEfektif.kelas',
            'penjadwalanKelas',
            'jamPelajaranEfektifKelas',
            'jamIstirahatEfektifKelas',
            'penjadwalanEfektif.kategoriPenjadwalan',
            'penjadwalanEfektif.organization',
        ]);

        // --- FILTERS ---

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

        $jadwalHarian = $query->get();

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
        $jadwal = PenjadwalanEfektifKelas::find($id);

        if (! $jadwal) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak ditemukan.',
            ], 404);
        }

        // Validate incoming request
        $validatedData = $request->validate([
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

            // 3. Sync Pelajaran (Lessons)
            if ($request->has('pelajaran')) {
                // Delete old ones
                $jadwal->jamPelajaranEfektifKelas()->delete();

                // Insert new ones
                $pelajaranData = collect($request->pelajaran)->map(function ($item) use ($jadwal) {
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
