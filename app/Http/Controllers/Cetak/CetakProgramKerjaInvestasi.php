<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Exports\RekapProgramKerjaInvestasiExport;
use Maatwebsite\Excel\Facades\Excel;

class CetakProgramKerjaInvestasi extends Controller
{
    public function cetakInvestasi(Request $request)
    {
        $user = Auth::user();
        $tahunAjarans = TahunPelajaran::all();
        if ($user->hasRole(['PLH', 'SUPER_ADMIN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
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
        $filterStatus = $request->input('status_approval', 'all');
        $filterBudgetPhase = $request->input('budget_phase', 'planning');
        if ($filterBudgetPhase === 'all') {
            $filterBudgetPhase = 'planning';
        }

        // HANYA ambil Program Kerja yang memiliki ProgramKerjaInvestasi
        $query = ProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereHas('programKerjaInvestasi', fn ($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class))
            ->with([
            'organization',
            'anggaranProgramKerja' => fn ($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class),
            'updateAnggaranProgramKerja' => fn ($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class),
            'aktor.employee',
            'aktor.darci',
            'anggaranProgramKerja.itemAnggaran',
            'anggaranProgramKerja.sumberDana',
            'anggaranProgramKerja.satuanKuantitas',
            'anggaranProgramKerja.satuanFrekuensi',
            'anggaranProgramKerja.satuanVolume',
            'updateAnggaranProgramKerja.itemAnggaran',
            'updateAnggaranProgramKerja.sumberDana',
            'updateAnggaranProgramKerja.satuanKuantitas',
            'updateAnggaranProgramKerja.satuanFrekuensi',
            'updateAnggaranProgramKerja.satuanVolume',
            'tanggalPelaksanaanKegiatan' => fn ($q) => $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class),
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

        $selectedTahunAjaran = 'Semua Tahun Ajaran';
        if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
            $tahunPelajaranObj = TahunPelajaran::find($filterTahunAjaran);
            if ($tahunPelajaranObj) {
                $selectedTahunAjaran = $tahunPelajaranObj->tahun_pelajaran ?? '2026/2027';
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

            $pdf = Pdf::loadView('pdf.program-kerja-investasi', $data)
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

            return Excel::download(new RekapProgramKerjaInvestasiExport($data), 'Rekap_Program_Kerja_Investasi_' . date('Y-m-d') . '.xlsx');
        }

        // Tampilkan halaman view dengan filter dan preview
        return view('cetak.rekap-program-kerja-investasi', [
            'tahunAjarans' => $tahunAjarans,
            'organizations' => $organizations,
            'programKerjas' => $programKerjas,
            'filterOrganization' => $filterOrganization,
            'filterTahunAjaran' => $filterTahunAjaran,
            'filterStatus' => $filterStatus,
            'statusApproval' => $statusApproval,
            'filterBudgetPhase' => $filterBudgetPhase,
        ]);
    }
}
