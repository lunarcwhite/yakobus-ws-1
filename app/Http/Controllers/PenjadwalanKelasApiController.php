<?php

namespace App\Http\Controllers;

use App\Models\PenjadwalanKelas;
use Illuminate\Http\Request;

class PenjadwalanKelasApiController extends Controller
{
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
}
