<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Slug\PicProject;
use App\Utils\Budget\BudgetItemCounter;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Exports\RekapProgramKerjaExport;
use App\Exports\RekapProgramKerjaLatarBelakangExport;
use Maatwebsite\Excel\Facades\Excel;

class CetakProgramKerjaController extends Controller
{
    /**
     * Menampilkan halaman dengan filter dan preview data
     * Atau generate PDF jika parameter cetak=pdf
     */
    public function cetakRekap(Request $request)
    {
        $user = Auth::user();
        $tahunAjarans = TahunPelajaran::all();
        if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $organizations = Organization::yangDitampilkan()->get();
        } else {
            $organizations = Organization::yangDitampilkan()->whereIn('id', $user->organizationIds())->get();
        }
        $statusApproval = StatusApproval::getOptions();

        // Ambil nilai filter dari request
        $filterOrganization = $request->input('organization', 'all');
        if ($filterOrganization !== 'all' && ! $organizations->contains('id', (int) $filterOrganization)) {
            $filterOrganization = $organizations->first()?->id ? (string) $organizations->first()->id : 'all';
        }
        $latestTahunPelajaran = TahunPelajaran::orderBy('id', 'desc')->first();
        $filterTahunAjaran = $request->input('tahun_ajaran', $latestTahunPelajaran?->id ?? 'all');
        $filterStatus = $request->input('status_approval', StatusApproval::DIAPPROVE_PLH->value);
        $filterInvestasi = $request->input('investasi', 'all');
        $filterBudgetPhase = $request->input('budget_phase', 'all');

        $query = ProgramKerja::with([
            'organization',
            'aktor.employee',
            'aktor.darci',
            'anggaranProgramKerja',
            'tanggalPelaksanaanKegiatan',
        ]);

        $query = \App\Utils\Database\QueryUtils::applyAccessControl($query);

        // Apply filter organization jika ada
        if ($filterOrganization && $filterOrganization != 'all') {
            $query->where('id_organization', $filterOrganization);
        }

        // Apply filter tahun ajaran jika ada
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $query->where('id_tahun_pelajaran', $filterTahunAjaran);
        }

        // Apply filter status jika ada
        if (filled($filterStatus) && $filterStatus != 'all') {
            $query->where('status_approval', $filterStatus);
        }

        // Apply filter investasi jika ada
        if ($filterInvestasi == 'non-investasi') {
            $query->doesntHave('programKerjaInvestasi');
        }

        // Subquery untuk mendapatkan nama organization
        $programKerjas = $query
            ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->select('program_kerja.*')
            ->orderBy('organization.nama_organization', 'asc')
            ->orderBy('program_kerja.nama_program_kerja', 'asc')
            ->get();

        if ($filterBudgetPhase && $filterBudgetPhase !== 'all') {
            foreach ($programKerjas as $programKerja) {
                $totalBudget = 0;
                $valSpp = 0;
                $valBos = 0;

                foreach ($programKerja->tanggalPelaksanaanKegiatan as $event) {
                    if ($filterBudgetPhase === 'design') {
                        $totalBudget += \App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event, false, false);
                        $valSpp += \App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event, true, false);
                        $valBos += \App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event, false, true);
                    } elseif ($filterBudgetPhase === 'planning') {
                        $totalBudget += \App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudget($event, false, false, false);
                        $valSpp += \App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudget($event, true, false, false);
                        $valBos += \App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudget($event, false, false, true);
                    } elseif ($filterBudgetPhase === 'preparation') {
                        $totalBudget += \App\Utils\Budget\BudgetPhaseCalculator::getPersiapanBudget($event, false, false);
                        $valSpp += \App\Utils\Budget\BudgetPhaseCalculator::getPersiapanBudget($event, true, false);
                        $valBos += \App\Utils\Budget\BudgetPhaseCalculator::getPersiapanBudget($event, false, true);
                    } elseif ($filterBudgetPhase === 'execution') {
                        $totalBudget += \App\Utils\Budget\BudgetPhaseCalculator::getExecutionBudget($event, false, false);
                        $valSpp += \App\Utils\Budget\BudgetPhaseCalculator::getExecutionBudget($event, true, false);
                        $valBos += \App\Utils\Budget\BudgetPhaseCalculator::getExecutionBudget($event, false, true);
                    } elseif ($filterBudgetPhase === 'realisasi') {
                        $totalBudget += \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, false, false);
                        $valSpp += \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, true, false);
                        $valBos += \App\Utils\Budget\BudgetPhaseCalculator::getRealisasiBudget($event, false, true);
                    }
                }

                $programKerja->custom_total_budget = $totalBudget;
                $programKerja->custom_val_spp = $valSpp;
                $programKerja->custom_val_bos = $valBos;
                $programKerja->has_custom_budget = true;
            }
        }

        // Tentukan tahun ajaran yang ditampilkan
        $selectedTahunAjaran = 'Semua Tahun Ajaran';
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $tahunPelajaranObj = TahunPelajaran::find($filterTahunAjaran);
            if ($tahunPelajaranObj) {
                $selectedTahunAjaran = $tahunPelajaranObj->tahun_pelajaran ?? '2026/2027';
            }
        } else {
            if ($latestTahunPelajaran) {
                $selectedTahunAjaran = $latestTahunPelajaran->tahun_pelajaran;
            }
        }

        // Jika parameter cetak=pdf, generate PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {
            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
                'filterBudgetPhase' => $filterBudgetPhase,
                'filterTahunAjaran' => $filterTahunAjaran,
            ];

            $pdf = Pdf::loadView('pdf.rekap-program-kerja', $data)
                ->setPaper('a4', 'landscape')
                ->setOption('margin-top', 10)
                ->setOption('margin-right', 10)
                ->setOption('margin-bottom', 10)
                ->setOption('margin-left', 10);

            return $pdf->stream('Rekap_Program_Kerja_' . date('Y-m-d') . '.pdf');
        }

        // Jika parameter cetak=excel, generate Excel
        if ($request->has('cetak') && $request->cetak == 'excel') {
            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
                'filterBudgetPhase' => $filterBudgetPhase,
                'filterTahunAjaran' => $filterTahunAjaran,
            ];

            return Excel::download(new RekapProgramKerjaExport($data), 'Rekap_Program_Kerja_' . date('Y-m-d') . '.xlsx');
        }

        // Tampilkan halaman view dengan filter dan preview
        return view('cetak.rekap-program-kerja', [
            'tahunAjarans' => $tahunAjarans,
            'organizations' => $organizations,
            'programKerjas' => $programKerjas,
            'filterOrganization' => $filterOrganization,
            'filterTahunAjaran' => $filterTahunAjaran,
            'filterStatus' => $filterStatus,
            'filterInvestasi' => $filterInvestasi,
            'statusApproval' => $statusApproval,
            'filterBudgetPhase' => $filterBudgetPhase,
        ]);
    }

    /**
     * Menampilkan halaman rekap latar belakang & kebutuhan isu dengan filter dan preview data
     * Atau generate PDF jika parameter cetak=pdf / Excel jika cetak=excel
     */
    public function cetakRekapLatarBelakang(Request $request)
    {
        $user = Auth::user();
        $tahunAjarans = TahunPelajaran::all();
        if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $organizations = Organization::yangDitampilkan()->get();
        } else {
            $organizations = Organization::yangDitampilkan()->whereIn('id', $user->organizationIds())->get();
        }
        $statusApproval = StatusApproval::getOptions();

        // Ambil nilai filter dari request (tanpa filterInvestasi & filterBudgetPhase)
        $filterOrganization = $request->input('organization', 'all');
        if ($filterOrganization !== 'all' && ! $organizations->contains('id', (int) $filterOrganization)) {
            $filterOrganization = $organizations->first()?->id ? (string) $organizations->first()->id : 'all';
        }
        $latestTahunPelajaran = TahunPelajaran::orderBy('id', 'desc')->first();
        $filterTahunAjaran = $request->input('tahun_ajaran', $latestTahunPelajaran?->id ?? 'all');
        $filterStatus = $request->input('status_approval', StatusApproval::DIAPPROVE_PLH->value);
        $showStatusApproval = $request->boolean('show_status_approval', false);

        $query = ProgramKerja::with([
            'organization',
            'aktor.employee',
            'aktor.darci',
        ]);

        $query = \App\Utils\Database\QueryUtils::applyAccessControl($query);

        // Apply filter organization jika ada
        if ($filterOrganization && $filterOrganization != 'all') {
            $query->where('id_organization', $filterOrganization);
        }

        // Apply filter tahun ajaran jika ada
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $query->where('id_tahun_pelajaran', $filterTahunAjaran);
        }

        // Apply filter status jika ada
        if (filled($filterStatus) && $filterStatus != 'all') {
            $query->where('status_approval', $filterStatus);
        }

        // Subquery untuk mendapatkan nama organization
        $programKerjas = $query
            ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->select('program_kerja.*')
            ->orderBy('organization.nama_organization', 'asc')
            ->orderBy('program_kerja.nama_program_kerja', 'asc')
            ->get();

        // Tentukan tahun ajaran yang ditampilkan
        $selectedTahunAjaran = 'Semua Tahun Ajaran';
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $tahunPelajaranObj = TahunPelajaran::find($filterTahunAjaran);
            if ($tahunPelajaranObj) {
                $selectedTahunAjaran = $tahunPelajaranObj->tahun_pelajaran ?? '2026/2027';
            }
        } else {
            if ($latestTahunPelajaran) {
                $selectedTahunAjaran = $latestTahunPelajaran->tahun_pelajaran;
            }
        }

        // Jika parameter cetak=pdf, generate PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {
            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
                'filterTahunAjaran' => $filterTahunAjaran,
                'showStatusApproval' => $showStatusApproval,
            ];

            $pdf = Pdf::loadView('pdf.rekap-program-kerja-latar-belakang', $data)
                ->setPaper('a4', 'landscape')
                ->setOption('margin-top', 10)
                ->setOption('margin-right', 10)
                ->setOption('margin-bottom', 10)
                ->setOption('margin-left', 10);

            return $pdf->stream('Rekap_Latar_Belakang_Project_' . date('Y-m-d') . '.pdf');
        }

        // Jika parameter cetak=excel, generate Excel
        if ($request->has('cetak') && $request->cetak == 'excel') {
            $selectedOrgName = 'Semua Unit/Divisi';
            if ($filterOrganization && $filterOrganization != 'all') {
                $orgObj = $organizations->firstWhere('id', $filterOrganization);
                if ($orgObj) {
                    $selectedOrgName = $orgObj->nama_organization;
                }
            }

            $selectedStatusLabel = 'Semua Status';
            if (filled($filterStatus) && $filterStatus != 'all' && isset($statusApproval[$filterStatus])) {
                $selectedStatusLabel = $statusApproval[$filterStatus];
            }

            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
                'filterTahunAjaran' => $filterTahunAjaran,
                'selectedOrganizationName' => $selectedOrgName,
                'selectedStatusLabel' => $selectedStatusLabel,
                'showStatusApproval' => $showStatusApproval,
            ];

            return Excel::download(new RekapProgramKerjaLatarBelakangExport($data), 'Rekap_Latar_Belakang_Project_' . date('Y-m-d') . '.xlsx');
        }

        // Tampilkan halaman view dengan filter dan preview
        return view('cetak.rekap-program-kerja-latar-belakang', [
            'tahunAjarans' => $tahunAjarans,
            'organizations' => $organizations,
            'programKerjas' => $programKerjas,
            'filterOrganization' => $filterOrganization,
            'filterTahunAjaran' => $filterTahunAjaran,
            'filterStatus' => $filterStatus,
            'statusApproval' => $statusApproval,
            'showStatusApproval' => $showStatusApproval,
        ]);
    }

    public function cetakPengembanganProject()
    {
        $records = ProgramKerja::whereHas('prokerPengembanganPembinaanHR')
            ->latest()
            ->get();

        $pdf = Pdf::loadView('pdf.pengembangan-project', [
            'records' => $records,
            'title' => 'Laporan Project Pengembangan',
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan-Pengembangan.pdf');
    }

    public function exportSemuaProgramKerja(Request $request)
    {
        $user = Auth::user();

        // 1. Ambil data dropdown sesuai hak akses user
        if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $organizations = Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id');
        } else {
            $organizations = Organization::yangPerluDitampilkan()
                ->whereIn('id', $user->organizationIds())
                ->pluck('nama_organization', 'id');
        }

        // 2. Cek apakah ini action untuk cetak PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {

            // Cegah timeout & out of memory HANYA saat generate PDF
            ini_set('max_execution_time', 500);
            ini_set('memory_limit', '2G');

            // Pindahkan query data KE DALAM SINI agar tidak membebani load view halaman biasa
            $query = ProgramKerja::with([
                'tahunPelajaran',
                'organization',
                'programOrganization',
                'kategoriOutcome',
                'tujuanStrategis',
                'kategoriProgramKerja',
                'outcome.indikatorOutcome',
                'outcome.outputOutcome',
                'tanggalPelaksanaanKegiatan.sasaranPeserta.jenjang',
                'faseProgramKerja.aktivitasKunci',
                'aktor.employee',
                'aktor.darci',
                'aktor.peran',
            ]);

            $query = \App\Utils\Database\QueryUtils::applyAccessControl($query);

            if ($request->filled('id_organization')) {
                $requestedOrg = (int) $request->id_organization;
                if ($user->hasRole(['PLH', 'SUPER_ADMIN']) || in_array($requestedOrg, array_map('intval', $user->organizationIds()), true)) {
                    $query->where('id_organization', $requestedOrg);
                }
            }

            $programKerjas = $query->get();

            // Ubah bagian pengecekan data kosong di Controller menjadi:
            if ($programKerjas->isEmpty()) {
                return response(
                    "<script>
            alert('Tidak ada data Program Kerja untuk Organisasi ini.');
            window.close(); // Otomatis menutup tab baru
        </script>"
                );
            }

            $programKerjas->transform(function ($item) {
                $result = app(BudgetItemCounter::class)->count($item->id);

                $item->pic_project = ProgramKerjaPicPicker::get($item) ?? 'Belum di set';
                $item['budgetGroupedTanggalPelaksanaanKegiatan'] = $result['tanggalPelaksanaanGrouped'];
                $item['total_budget'] = $result['total_budget'];

                return $item;
            });

            $groupedProgramKerja = $programKerjas->groupBy(function ($item) {
                return $item->organization->nama_organization ?? 'Tanpa Unit / Divisi';
            });

            $pdf = Pdf::loadView('pdf.program-kerja-export-all', [
                'groupedProgramKerja' => $groupedProgramKerja,
            ]);

            $pdf->setPaper('a4', 'landscape');

            $namaFile = "Project_Export_" . now()->format('Y_m_d_H_i_s') . ".pdf";
            return $pdf->stream($namaFile);
        }

        // 3. Jika request BUKAN cetak pdf, tampilkan View untuk filter saja
        return view('cetak.cetak-all-data-project', [
            'organizations' => $organizations,
        ]);
    }
}
