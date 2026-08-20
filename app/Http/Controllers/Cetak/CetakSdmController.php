<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use Barryvdh\DomPDF\Facade\Pdf;

class CetakSdmController extends Controller
{
    public function cetak($id)
    {
        $query = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee',
            'daftarSdmPersiapan.aktorSdmPersiapan',
        ]);

        $record = QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')
            ->where('id', $id)
            ->firstOrFail();

        $pdf = Pdf::loadView('pdf.sdm', [
            'record' => $record,
            'title' => 'Daftar SDM Bukan Panitia',
        ]);

        $pdf->setPaper('a4', 'portrait');

        $eventName = $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? ('Event-' . $id);
        $filename = 'Daftar-SDM-' . str_replace([' ', '/', '\\'], '-', $eventName) . '.pdf';

        return $pdf->stream($filename);
    }
}
