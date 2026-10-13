<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\ProgramKerja;
use App\Utils\Database\QueryUtils;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CetakProjectReportController extends Controller
{
    public function cetak($id)
    {
        $query = ProgramKerja::with([
            'organization',
            'outcome.indikatorOutcome',
            'tanggalPelaksanaanKegiatan.tanggalPelaksanaanKegiatanDesain',
            'anggaranProgramKerja.itemAnggaran',
            'anggaranProgramKerja.sumberDana',
            'anggaranProgramKerja.satuanKuantitas',
            'anggaranProgramKerja.satuanFrekuensi',
            'anggaranProgramKerja.satuanVolume',
            'anggaranProgramKerja.updateAnggaranProgramKerja',
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan',
            'tanggalFrekuensiPelaksanaanProject.outputKunciFrekuensiKegiatan',
            'tanggalFrekuensiPelaksanaanProject.tujuanEventFrekuensi',
            'tanggalFrekuensiPelaksanaanProject.rincianPeserta',
            'tanggalFrekuensiPelaksanaanProject.aktorPanitia',
            'tanggalFrekuensiPelaksanaanProject.rundownEventPersiapan',
            'tanggalFrekuensiPelaksanaanProject.daftarMateriPersiapan',
            'feedbackRefleksiProgramKerja.creator',
        ]);

        $record = QueryUtils::applyAccessControl($query)->where('id', $id)->firstOrFail();

        $realisasiAnggaran = \App\Models\RealisasiAnggaran::whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan', function ($q) use ($id) {
            $q->where('id_program_kerja', $id);
        })->with([
            'itemAnggaran',
            'satuanKuantitas',
            'satuanFrekuensi',
            'satuanVolume',
            'notaRealisasiAnggaran',
            'tanggalFrekuensi.tanggalPelaksanaanKegiatan'
        ])->get();

        $record->setRelation('realisasiAnggaran', $realisasiAnggaran);

        $pdf = Pdf::loadView('pdf.project-report', [
            'record' => $record,
            'title' => 'Laporan Pertanggungjawaban (LPJ) Konsolidasi Project',
        ]);

        $pdf->setPaper('a4', 'landscape');

        $filename = 'Project-Report-' . str_replace([' ', '/', '\\'], '-', $record->nama_program_kerja ?? $id) . '.pdf';

        return $pdf->stream($filename);
    }
}
