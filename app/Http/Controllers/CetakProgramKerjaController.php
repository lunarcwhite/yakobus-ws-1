<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProgramKerja;
use Barryvdh\DomPDF\Facade\Pdf;

class CetakProgramKerjaController extends Controller
{

    public function cetakRekap(Request $request)
    {
        $query = ProgramKerja::with([
            'organization',
            'sasaranPeserta.jenjang',
            'sasaranPeserta.satuanPeserta',
            'aktor.employee',
            'aktor.darci'
        ]);

        // Filter berdasarkan unit (jika ada)
        if ($request->has('unit_id') && $request->id_organization) {
            $query->where('id_organization', $request->id_organization);
        }

        // Subquery untuk mendapatkan nama organization
        $programKerjas = $query
            ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->select('program_kerja.*')
            ->orderBy('organization.nama_organization', 'asc')
            ->orderBy('program_kerja.nama_program_kerja', 'asc')
            ->get();

        $data = [
            'programKerjas' => $programKerjas,
            'tahunAjaran' => '2025/2026',
        ];

        $pdf = Pdf::loadView('pdf.rekap-program-kerja', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('margin-top', 10)
            ->setOption('margin-right', 10)
            ->setOption('margin-bottom', 10)
            ->setOption('margin-left', 10);

        return $pdf->stream('Rekap_Program_Kerja_' . date('Y-m-d') . '.pdf');
    }
}
