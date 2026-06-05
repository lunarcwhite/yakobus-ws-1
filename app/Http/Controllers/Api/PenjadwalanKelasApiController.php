<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\PenjadwalanKelas;
use App\Models\ProgramKerja;
use App\Slug\PicProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenjadwalanKelasApiController extends Controller
{
    public function getPenjadwalanKelas(Request $request)
    {
        // 1. Base Query with Eager Loading to prevent N+1 queries
        $query = PenjadwalanKelas::with([
            'kelas.organization',
            'kelas.jenjang', // If you have a Jenjang model
            'jamIstirahat',
            'jamPelajaran',
        ]);

        $user = auth()->user();

        // 2. Optional Filter: By Unit Name (e.g., "SMA", "SMP")
        if ($request->has('unit_name') && $request->unit_name) {
            $unitName = $request->unit_name;
            $query->whereHas('kelas.organization', function ($q) use ($unitName) {
                $q->where('nama_organization', $unitName);
            });
        } elseif ($user && !$user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $orgIds = [];
            if ($user->id_organization) {
                $orgIds[] = $user->id_organization;
            }
            if ($user->hasRole('PIC')) {
                $picOrgIds = ProgramKerja::whereHas('aktor', function ($sq) use ($user) {
                    $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                       ->where('id_peran', PicProject::getId());
                })->pluck('id_organization')->toArray();
                $orgIds = array_merge($orgIds, $picOrgIds);
            }

            if (!empty($orgIds)) {
                $query->whereHas('kelas', function($q) use ($orgIds) {
                    $q->whereIn('id_organization', array_unique($orgIds));
                });
            } else {
                $query->whereRaw('1 = 0');
            }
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

            // Map lesson times neatly into an array of objects
            $pelajaran = $jadwal->jamPelajaran->map(function ($lesson) {
                return [
                    'id' => (string) $lesson->id,
                    'mulai' => $lesson->jam_mulai,
                    'selesai' => $lesson->jam_selesai,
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
                'pelajaran' => $pelajaran,
                'kelas' => $kelasDetail,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Get class schedules successfully',
            'data' => $mapped->values(), // values() resets the array keys after sorting
        ], 200);
    }

    public function showPenjadwalanKelas($id)
    {
        // Eager load relationships so we don't hit the N+1 query problem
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

    public function editPenjadwalanKelas(Request $request, $id)
    {
        // 1. Basic Validation
        $validated = $request->validate([
            'hari' => 'required|string',
            'waktuSekolah.mulai' => 'required',
            'waktuSekolah.selesai' => 'required',
            'waktuPembelajaran.mulai' => 'nullable',
            'waktuPembelajaran.selesai' => 'nullable',
            'istirahat' => 'array',
            'pelajaran' => 'array',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $penjadwalan = PenjadwalanKelas::findOrFail($id);

            // 2. Update Parent Record
            $penjadwalan->update([
                'nama_hari' => $request->input('hari'),
                'jam_mulai_sekolah' => $request->input('waktuSekolah.mulai'),
                'jam_selesai_sekolah' => $request->input('waktuSekolah.selesai'),
                'jam_efektif_mulai_pembelajaran' => $request->input('waktuPembelajaran.mulai'),
                'jam_efektif_selesai_pembelajaran' => $request->input('waktuPembelajaran.selesai'),
            ]);

            // 3. Sync Nested Arrays
            $this->syncIstirahatApi($penjadwalan, $request->input('istirahat', []));
            $this->syncPelajaranApi($penjadwalan, $request->input('pelajaran', []));

            return response()->json([
                'success' => true,
                'message' => 'Class schedule updated successfully',
            ]);
        });
    }

    // --- HELPER METHODS FOR SYNCING ---

    private function syncIstirahatApi($penjadwalan, array $istirahatData): void
    {
        // Find IDs to keep, delete the rest
        $submittedIds = collect($istirahatData)->pluck('id')->filter()->toArray();
        $penjadwalan->jamIstirahat()->whereNotIn('id', $submittedIds)->delete();

        // Update or Create
        foreach ($istirahatData as $break) {
            $penjadwalan->jamIstirahat()->updateOrCreate(
                ['id' => $break['id'] ?? null], // If no ID, it creates a new record
                [
                    'jam_mulai' => $break['mulai'],
                    'jam_selesai' => $break['selesai'],
                ]
            );
        }
    }

    private function syncPelajaranApi($penjadwalan, array $pelajaranData): void
    {
        // Find IDs to keep, delete the rest
        $submittedIds = collect($pelajaranData)->pluck('id')->filter()->toArray();
        $penjadwalan->jamPelajaran()->whereNotIn('id', $submittedIds)->delete();

        // Update or Create
        foreach ($pelajaranData as $jp) {
            $penjadwalan->jamPelajaran()->updateOrCreate(
                ['id' => $jp['id'] ?? null], // If no ID, it creates a new record
                [
                    'jam_mulai' => $jp['mulai'],
                    'jam_selesai' => $jp['selesai'],
                ]
            );
        }
    }
}
