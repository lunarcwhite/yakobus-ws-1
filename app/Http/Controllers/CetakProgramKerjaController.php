<?php

namespace App\Http\Controllers;

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Slug\PicProject;
use App\Utils\BudgetItemCounter;
use App\Utils\ProgramKerjaPicPicker;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        if ($user->hasRole('PLH')) {
            $organizations = Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])->get();
        } else {
            $organizations = Organization::where('id', $user->id_organization)->get();
        }
        $statusApproval = StatusApproval::getOptions();

        // Ambil nilai filter dari request
        $filterOrganization = $request->input('organization', 'all');
        // $filterTahunAjaran = $request->input('tahun_ajaran', 'all');
        $filterStatus = $request->input('status_approval', 'all');

        $query = ProgramKerja::with([
            'organization',
            'aktor.employee',
            'aktor.darci',
            'anggaranProgramKerja',
        ]);

        // Apply filter organization jika ada
        if ($filterOrganization && $filterOrganization != 'all') {
            $query->where('id_organization', $filterOrganization);
        }

        // Apply filter tahun ajaran jika ada
        // if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
        //     $query->where('id_tahun_pelajaran', $filterTahunAjaran);
        // }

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
        $selectedTahunAjaran = '2026/2027'; // default
        // if ($filterTahunAjaran && $filterTahunAjaran != 'all') {
        //     $tahunPelajaranObj = TahunPelajaran::find($filterTahunAjaran);
        //     if ($tahunPelajaranObj) {
        //         $selectedTahunAjaran = $tahunPelajaranObj->tahun_pelajaran ?? '2026/2027';
        //     }
        // }

        // Jika parameter cetak=pdf, generate PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {
            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
            ];

            $pdf = Pdf::loadView('pdf.rekap-program-kerja', $data)
                ->setPaper('a4', 'landscape')
                ->setOption('margin-top', 10)
                ->setOption('margin-right', 10)
                ->setOption('margin-bottom', 10)
                ->setOption('margin-left', 10);

            return $pdf->stream('Rekap_Program_Kerja_' . date('Y-m-d') . '.pdf');
        }

        // Tampilkan halaman view dengan filter dan preview
        return view('cetak.rekap-program-kerja', [
            'tahunAjarans' => $tahunAjarans,
            'organizations' => $organizations,
            'programKerjas' => $programKerjas,
            'filterOrganization' => $filterOrganization,
            // 'filterTahunAjaran' => $filterTahunAjaran,
            'filterStatus' => $filterStatus,
            'statusApproval' => $statusApproval,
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

    public function exportSemuaProgramKerja()
    {
        // 1. Cegah timeout & out of memory
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '1G');

        // 2. Ambil SEMUA data beserta relasinya
        $programKerjas = ProgramKerja::with([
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
        ])->get();

        // 3. Transformasi data (menambahkan budget & PIC)
        $programKerjas->transform(function ($item) {
            $result = app(BudgetItemCounter::class)->count($item->id);

            $item->pic_project = ProgramKerjaPicPicker::get($item) ?? 'Belum di set';
            $item['budgetGroupedTanggalPelaksanaanKegiatan'] = $result['tanggalPelaksanaanGrouped'];
            $item['total_budget'] = $result['total_budget'];

            return $item;
        });

        // 4. Grouping data berdasarkan Unit/Divisi
        $groupedProgramKerja = $programKerjas->groupBy(function ($item) {
            return $item->organization->nama_organization ?? 'Tanpa Unit / Divisi';
        });

        // 5. Render view ke PDF
        $pdf = Pdf::loadView('pdf.program-kerja-export-all', [
            'groupedProgramKerja' => $groupedProgramKerja,
        ]);

        $pdf->setPaper('a4', 'landscape');

        // 6. Gunakan stream() agar PDF terbuka (preview) di tab baru browser, bukan langsung terdownload
        return $pdf->stream("Semua_Project_Export_" . now()->format('Y_m_d_H_i_s') . ".pdf");
    }
}
