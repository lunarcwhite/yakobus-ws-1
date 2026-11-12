<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\StatusApproval;
use App\Models\TahunPelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ProjectApiController extends Controller
{
    public function getTahunPelajaran()
    {
        try {
            $data = TahunPelajaran::all(['id', 'tahun_pelajaran']);

            return response()->json([
                'success' => true,
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getDivision()
    {

        try {
            $data = Organization::yangPerluDitampilkan()->get(['id', 'nama_organization']);

            return response()->json([
                'success' => true,
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getProject(Request $request)
    {
        try {
            $query = $projects = ProgramKerja::with(['organization', 'tahunPelajaran'])
                ->orderBy('created_at', 'desc');

            if ($request->filled('unit_id')) {
                $query->where('id_organization', $request->unit_id);
            }

            if ($request->filled('status_approval')) {
                $query->where('status_approval', $request->status_approval);
            }

            $projects = $query->get();

            $formattedProjects = $projects->map(function ($project) {
                return $this->transformProject($project);
            });

            return response()->json([
                'success' => true,
                'data' => $formattedProjects,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getProjectHRDivision(Request $request)
    {
        try {

            $query = ProgramKerja::with(['organization', 'tahunPelajaran', 'tanggalPelaksanaanKegiatan.statusWarnaKegiatan'])
                ->orderBy('created_at', 'desc')
                ->whereHas('prokerPengembanganPembinaanHR');

            if ($request->filled('unit_id')) {
                $query->where('id_organization', $request->unit_id);
            }

            if ($request->filled('status_approval')) {
                $query->where('status_approval', $request->status_approval);
            }

            if ($request->filled('id_status_warna_kegiatan')) {
                $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($request) {
                    $q->where('id_status_warna_kegiatan', $request->id_status_warna_kegiatan);
                });
            }

            if ($request->filled('status_warna')) {
                $query->whereHas('tanggalPelaksanaanKegiatan.statusWarnaKegiatan', function ($q) use ($request) {
                    $q->where('status', 'like', '%' . $request->status_warna . '%');
                });
            }

            $projects = $query->get();

            $simplifiedData = $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'kode_program_kerja' => $project->kode_program_kerja,
                    'nama_program_kerja' => $project->nama_program_kerja,
                    // 'latar_belakang_kebutuhan_isu' => $project->latar_belakang_kebutuhan_isu,
                    // 'latar_belakang_konteks' => $project->latar_belakang_konteks,
                    'tanggal_mulai_rentang_program' => $project->tanggal_mulai_rentang_program,
                    'tanggal_selesai_rentang_program' => $project->tanggal_selesai_rentang_program,
                    // 'kriteria_sasaran_peserta' => $project->kriteria_sasaran_peserta,
                    // 'keterangan' => $project->keterangan,
                    'nama_organization' => $project->organization->nama_organization ?? null,
                    'nama_organization_full' => $project->organization->nama_organization_full ?? null,
                    'kategori_organization' => $project->organization->kategori ?? null,
                    'tahun_pelajaran' => $project->tahunPelajaran->tahun_pelajaran ?? null,

                    'tanggal_pelaksanaan_kegiatan' => $project->tanggalPelaksanaanKegiatan->map(function ($kegiatan) {
                        return [
                            'nama_kegiatan' => $kegiatan->nama_kegiatan,
                            'is_event_tambahan' => (bool) $kegiatan->is_event_tambahan,
                            'tanggal_mulai_kegiatan' => $kegiatan->tanggal_mulai_kegiatan,
                            'tanggal_selesai_kegiatan' => $kegiatan->tanggal_selesai_kegiatan,
                            'nama_event_dengan_tanggal' => $kegiatan->nama_event_dengan_tanggal,
                            'id_status_warna_kegiatan' => $kegiatan->id_status_warna_kegiatan,
                            'status_warna' => $kegiatan->statusWarnaKegiatan ? [
                                'id' => $kegiatan->statusWarnaKegiatan->id,
                                'status' => $kegiatan->statusWarnaKegiatan->status,
                                'kode_hex' => $kegiatan->statusWarnaKegiatan->kode_hex,
                                'makna' => $kegiatan->statusWarnaKegiatan->makna,
                                'masuk_grid' => $kegiatan->statusWarnaKegiatan->masuk_grid,
                            ] : null,
                        ];
                    }),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $simplifiedData,
            ], 200);

        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getProjectHRDivisionOld(Request $request)
    {
        try {
            $query = $projects = ProgramKerja::with(['organization', 'tahunPelajaran',
                'tanggalPelaksanaanKegiatan', 'tanggalPelaksanaanKegiatan.sasaranPeserta.jenjang',
                'tanggalPelaksanaanKegiatan.sasaranPeserta.satuanPeserta'])
                ->orderBy('created_at', 'desc');

            $query->whereHas('prokerPengembanganPembinaanHR');

            if ($request->filled('unit_id')) {
                $query->where('id_organization', $request->unit_id);
            }

            $projects = $query->get();

            return response()->json([
                'success' => true,
                'data' => $projects,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getDetailProject($id)
    {
        try {
            $project = ProgramKerja::with('organization')->find($id);

            if (! $project) {
                return response()->json(['success' => false, 'message' => 'Project not found'], 404);
            }

            $response = $this->transformProject($project);

            return response()->json([
                'success' => true,
                'data' => $response,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getAllProjectPhase(Request $request)
    {
        try {
            $query = ProgramKerja::with([
                'faseProgramKerja.faseAktifitas',
                'faseProgramKerja.aktivitasKunci',
            ])->orderBy('created_at', 'desc');

            if ($request->filled('status_approval')) {
                $query->where('status_approval', $request->status_approval);
            }

            $projects = $query->get();

            $formattedData = $projects->map(function ($project) {
                return $this->formatPhaseProjectGroup($project);
            })->values();

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getProjectPhase($id)
    {
        try {
            $project = ProgramKerja::with([
                'faseProgramKerja.faseAktifitas',
                'faseProgramKerja.aktivitasKunci',
            ])->find($id);

            if (! $project) {
                return response()->json(['success' => false, 'message' => 'Project not found'], 404);
            }

            $formattedData = $this->formatPhaseProjectGroup($project);

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getAllProjectTanggalPelaksanaan(Request $request)
    {
        try {

            $query = ProgramKerja::with('tanggalPelaksanaanKegiatan.statusWarnaKegiatan')
                ->orderBy('created_at', 'desc');

            if ($request->filled('status_approval')) {
                $query->where('status_approval', $request->status_approval);
            }

            if ($request->filled('id_status_warna_kegiatan')) {
                $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($request) {
                    $q->where('id_status_warna_kegiatan', $request->id_status_warna_kegiatan);
                });
            }

            if ($request->filled('status_warna')) {
                $query->whereHas('tanggalPelaksanaanKegiatan.statusWarnaKegiatan', function ($q) use ($request) {
                    $q->where('status', 'like', '%' . $request->status_warna . '%');
                });
            }

            $projects = $query->get();

            $formattedData = $projects->map(function ($project) {
                return $this->formatProjectSchedule($project);
            })->values();

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getProjectTanggalPelaksanaan($id)
    {

        try {
            $project = ProgramKerja::with('tanggalPelaksanaanKegiatan.statusWarnaKegiatan')->find($id);

            if (! $project) {
                return response()->json(['success' => false, 'message' => 'Project not found'], 404);
            }

            $formattedData = $this->formatProjectSchedule($project);

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getAllProjectRaci(Request $request)
    {
        try {

            $query = ProgramKerja::with([
                'aktor.employee',
                'aktor.darci',
                'aktor.peran',
            ])->orderBy('created_at', 'desc');

            if ($request->filled('status_approval')) {
                $query->where('status_approval', $request->status_approval);
            }

            $projects = $query->get();

            $formattedData = $projects->map(function ($project) {
                return $this->formatProjectRaci($project);
            })->values();

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getProjectRaci($id)
    {
        try {
            $project = ProgramKerja::with([
                'aktor.employee',
                'aktor.darci',
                'aktor.peran',
            ])->find($id);

            if (! $project) {
                return response()->json(['success' => false, 'message' => 'Project not found'], 404);
            }

            $formattedData = $this->formatProjectRaci($project);

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getAllPICProject(Request $request)
    {
        try {
            $query = ProgramKerja::with([
                'aktor' => function ($query) {

                    $query->whereHas('peran', function ($q) {
                        $q->whereIn('peran', ['PIC Project', 'PIC Program']);
                    })
                        ->with(['employee', 'darci', 'peran']);
                },
            ])->orderBy('created_at', 'desc');

            if ($request->filled('status_approval')) {
                $query->where('status_approval', $request->status_approval);
            }

            $projects = $query->get();

            $formattedData = $projects->map(function ($project) {
                return $this->formatProjectPIC($project);
            })->values();

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    public function getPICProject($id)
    {
        try {
            $project = ProgramKerja::with([
                'aktor' => function ($query) {
                    $query->whereHas('peran', function ($q) {
                        $q->whereIn('peran', ['PIC Project', 'PIC Program']);
                    })
                        ->with(['employee', 'darci', 'peran']);
                },
            ])->find($id);

            if (! $project) {
                return response()->json(['success' => false, 'message' => 'Project not found'], 404);
            }

            $formattedData = $this->formatProjectPIC($project);

            return response()->json([
                'success' => true,
                'data' => $formattedData,
            ], 200);
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    private function transformProject($project)
    {

        return [
            'id' => $project->id,
            'nama_project' => $project->nama_program_kerja,
            'unit_division' => $project->organization ? $project->organization->nama_organization : '-',
            'latar_belakang_kebutuhan_isu' => $project->latar_belakang_kebutuhan_isu,
            'latar_belakang_konteks' => $project->latar_belakang_konteks,

            'tanggal_mulai_rentang_program' => $this->formatDate($project->tanggal_mulai_rentang_program),
            'tanggal_selesai_rentang_program' => $this->formatDate($project->tanggal_selesai_rentang_program),

            'kriteria_sasaran_peserta' => $project->kriteria_sasaran_peserta,
            'status_approval' => $this->mapStatusApproval($project->status_approval),

            'stamp_diajukan' => $this->formatDateTime($project->stamps_diajukan),
            'stamp_diapprove_kepala_unit' => $this->formatDateTime($project->stamps_diapprove_kepala_unit),
            'stamp_diapprove_plh' => $this->formatDateTime($project->stamps_diapprove_plh),
            'batas_waktu_approve_kepala_unit' => $this->formatDateTime($project->batas_waktu_diapprove),
        ];
    }

    private function formatProjectSchedule($project)
    {

        $schedule = $project->tanggalPelaksanaanKegiatan->map(function ($kegiatan) {
            return [
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'is_event_tambahan' => (bool) $kegiatan->is_event_tambahan,
                'tanggal_mulai' => $this->formatDateTime($kegiatan->tanggal_mulai_kegiatan),
                'tanggal_selesai' => $this->formatDateTime($kegiatan->tanggal_selesai_kegiatan),
                'id_status_warna_kegiatan' => $kegiatan->id_status_warna_kegiatan,
                'status_warna' => $kegiatan->statusWarnaKegiatan ? [
                    'id' => $kegiatan->statusWarnaKegiatan->id,
                    'status' => $kegiatan->statusWarnaKegiatan->status,
                    'kode_hex' => $kegiatan->statusWarnaKegiatan->kode_hex,
                    'makna' => $kegiatan->statusWarnaKegiatan->makna,
                    'masuk_grid' => $kegiatan->statusWarnaKegiatan->masuk_grid,
                ] : null,
            ];
        });

        return [
            'id' => $project->id,
            'nama_project' => $project->nama_program_kerja,
            'tanggal_pelaksanaan' => $schedule,
        ];
    }

    private function formatPhaseProjectGroup($project)
    {
        $phases = $project->faseProgramKerja->map(function ($fase) {

            $activities = $fase->aktivitasKunci->map(function ($aktivitas) {
                return [
                    'nama_aktivitas' => $aktivitas->aktivitas_kunci,
                    'output_aktivitas' => $aktivitas->output_kunci,
                ];
            });

            return [
                'nama_fase' => $fase->faseAktifitas ? $fase->faseAktifitas->fase : '-',
                'aktivitas' => $activities,
            ];
        });

        return [
            'id' => $project->id,
            'nama_project' => $project->nama_program_kerja,
            'fase' => $phases,
        ];
    }

    private function formatProjectRaci($project)
    {
        $raciList = $project->aktor->map(function ($actor) {
            return [
                'nama' => $actor->employee ? $actor->employee->nama : '-',
                'raci' => $actor->darci ? $actor->darci->darci : '-',
                'peran' => $actor->peran ? $actor->peran->peran : '-',
                'unit_divisi_terlibat' => $actor->unit_bagian_terkait,
            ];
        });

        return [
            'id' => $project->id,
            'nama_project' => $project->nama_program_kerja,
            'aktor' => $raciList,
        ];
    }

    private function formatProjectPIC($project)
    {
        $picList = $project->aktor->map(function ($actor) {
            return [
                'nama' => $actor->employee ? $actor->employee->nama : '-',
                'raci' => $actor->darci ? $actor->darci->darci : '-',
                'peran' => $actor->peran ? $actor->peran->peran : '-',
                'unit_divisi_terlibat' => $actor->unit_bagian_terkait,
            ];
        });

        return [
            'id' => $project->id,
            'nama_project' => $project->nama_program_kerja,
            'pic_list' => $picList,
        ];
    }

    private function handleError(\Exception $e)
    {
        // Log the error for debugging purposes
        Log::error('API Error: '.$e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Internal Server Error',
            'error' => env('APP_DEBUG') ? $e->getMessage() : null,
        ], 500);
    }

    private function formatDate($date)
    {
        if (! $date) {
            return null;
        }
        try {
            return Carbon::parse($date)->translatedFormat('Y-m-d');
        } catch (\Exception $e) {
            return $date;
        }
    }

    private function formatDateTime($date)
    {
        if (! $date) {
            return null;
        }
        try {
            return Carbon::parse($date)->translatedFormat('Y-m-d H:i');
        } catch (\Exception $e) {
            return $date;
        }
    }

    private function mapStatusApproval($status)
    {
        if ($status == null) {
            return 'Unknown Status';
        }

        $value = $status instanceof StatusApproval ? $status->value : $status;

        $statusMap = [
            0 => 'Pending',                         // PENDING
            1 => 'Approved by Kepala Unit',         // DIAPPROVE_KEPALA_UNIT
            2 => 'Rejected by Kepala Unit',         // DIREJECT_KEPALA_UNIT
            3 => 'Submitted',                       // DIAJUKAN
            4 => 'Submitted to PLH',                // DIAJUKAN_KE_PLH
            5 => 'Rejected by PLH',                 // DIREJECT_PLH
            6 => 'Approved by PLH',                 // DIAPPROVE_PLH
        ];

        return $statusMap[$value] ?? 'Unknown Status';
    }
}
