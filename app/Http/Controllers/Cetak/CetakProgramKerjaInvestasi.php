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
        if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            $organizations = Organization::yangDitampilkan()->get();
        } else {
            $organizations = Organization::yangDitampilkan()->where('id', $user->id_organization)->get();
        }
        $statusApproval = StatusApproval::getOptions();

        // Ambil nilai filter dari request
        $filterOrganization = $request->input('organization', 'all');
        // $filterTahunAjaran = $request->input('tahun_ajaran', 'all');
        $filterStatus = $request->input('status_approval', 'all');

        // HANYA ambil Program Kerja yang memiliki ProgramKerjaInvestasi
        $query = ProgramKerja::has('programKerjaInvestasi')->with([
            'organization',
            'aktor.employee',
            'aktor.darci',
            'anggaranProgramKerja.itemAnggaran',
            'anggaranProgramKerja.sumberDana',
            'anggaranProgramKerja.satuanKuantitas',
            'anggaranProgramKerja.satuanFrekuensi',
            'anggaranProgramKerja.satuanVolume',
        ]);

        // Apply filter organization jika ada
        if ($filterOrganization && $filterOrganization != 'all') {
            $query->where('id_organization', $filterOrganization);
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

        $selectedTahunAjaran = '2026/2027'; // default

        // Jika parameter cetak=pdf, generate PDF
        if ($request->has('cetak') && $request->cetak == 'pdf') {
            $data = [
                'programKerjas' => $programKerjas,
                'organization' => $organizations,
                'tahunPelajaran' => $tahunAjarans,
                'tahunAjaran' => $selectedTahunAjaran,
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
            ];

            return Excel::download(new RekapProgramKerjaInvestasiExport($data), 'Rekap_Program_Kerja_Investasi_' . date('Y-m-d') . '.xlsx');
        }

        // Tampilkan halaman view dengan filter dan preview
        return view('cetak.rekap-program-kerja-investasi', [
            'tahunAjarans' => $tahunAjarans,
            'organizations' => $organizations,
            'programKerjas' => $programKerjas,
            'filterOrganization' => $filterOrganization,
            'filterStatus' => $filterStatus,
            'statusApproval' => $statusApproval,
        ]);
    }
}
