<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Utils\Budget\BudgetItemCounter;
use App\Utils\Database\QueryUtils;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CetakPurchasingController extends Controller
{
    /**
     * Cetak satu project purchasing (GA1/GA2/Yayasan atau investasi).
     */
    public function cetakSatu($id)
    {
        $query = ProgramKerja::with([
            'organization',
            'programKerjaInvestasi',
            'anggaranProgramKerja.itemAnggaran',
            'anggaranProgramKerja.sumberDana',
            'anggaranProgramKerja.satuanKuantitas',
            'anggaranProgramKerja.satuanFrekuensi',
            'anggaranProgramKerja.satuanVolume',
            'tanggalPelaksanaanKegiatan',
        ]);

        $record = QueryUtils::applyAccessControl($query)->where('id', $id)->firstOrFail();

        $result = BudgetItemCounter::count($record->id);
        $record->budgetGroupedTanggalPelaksanaanKegiatan = $result['tanggalPelaksanaanGrouped'];
        $record->total_budget = $result['total_budget'];

        $pdf = Pdf::loadView('pdf.purchasing-project-satu', [
            'record' => $record,
        ]);

        $pdf->setPaper('a4', 'landscape');

        $filename = 'Purchasing-Project-' . str_replace([' ', '/', '\\'], '-', $record->nama_program_kerja ?? $id) . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Cetak rekap semua project purchasing (GA1/GA2/Yayasan + investasi).
     */
    public function cetakSemua(Request $request)
    {
        $query = ProgramKerja::with([
            'organization',
            'programKerjaInvestasi',
            'anggaranProgramKerja.itemAnggaran',
            'anggaranProgramKerja.sumberDana',
            'anggaranProgramKerja.satuanKuantitas',
            'anggaranProgramKerja.satuanFrekuensi',
            'anggaranProgramKerja.satuanVolume',
            'tanggalPelaksanaanKegiatan',
        ]);

        $query = QueryUtils::applyAccessControl($query);

        $programKerjas = $query
            ->leftJoin('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->select('program_kerja.*')
            ->orderBy('organization.nama_organization', 'asc')
            ->orderBy('program_kerja.nama_program_kerja', 'asc')
            ->get();

        // Hitung budget per project
        foreach ($programKerjas as $programKerja) {
            $items = \App\Models\AnggaranProgramKerja::where('id_program_kerja', $programKerja->id)->get();
            $programKerja->total_budget_raw = (float) $items->sum('total_budget_line');
            $programKerja->total_budget = \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($programKerja->total_budget_raw);
        }

        $pdf = Pdf::loadView('pdf.purchasing-project-semua', [
            'programKerjas' => $programKerjas,
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->stream('Rekap-Purchasing-Project-' . date('Y-m-d') . '.pdf');
    }
}
