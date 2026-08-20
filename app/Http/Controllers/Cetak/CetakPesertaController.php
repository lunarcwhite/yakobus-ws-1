<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use Barryvdh\DomPDF\Facade\Pdf;

class CetakPesertaController extends Controller
{
    public function cetak($id)
    {
        $query = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee',
            'rincianPeserta.kategoriAktor',
        ]);

        $record = QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')
            ->where('id', $id)
            ->firstOrFail();

        $pdf = Pdf::loadView('pdf.peserta', [
            'record' => $record,
            'title' => 'Daftar Peserta Event',
        ]);

        $pdf->setPaper('a4', 'portrait');

        $eventName = $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? ('Event-' . $id);
        $filename = 'Daftar-Peserta-' . str_replace([' ', '/', '\\'], '-', $eventName) . '.pdf';

        return $pdf->stream($filename);
    }
}
