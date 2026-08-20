<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CetakPanitiaController extends Controller
{
    public function cetak(Request $request, $id)
    {
        $query = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee',
            'panitiaEventPersiapan.peranPanitia',
            'panitiaEventPersiapan.aktorPanitiaPersiapan.employee',
        ]);

        $record = QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')
            ->where('id', $id)
            ->firstOrFail();

        $formatKehadiran = $request->query('format_kehadiran', 'none');

        $pdf = Pdf::loadView('pdf.panitia', [
            'record' => $record,
            'title' => 'Susunan Panitia Event',
            'formatKehadiran' => $formatKehadiran,
        ]);

        $pdf->setPaper('a4', 'portrait');

        $eventName = $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? ('Event-' . $id);
        $filename = 'Susunan-Panitia-' . str_replace([' ', '/', '\\'], '-', $eventName) . '.pdf';

        return $pdf->stream($filename);
    }
}
