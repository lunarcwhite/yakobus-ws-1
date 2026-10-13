<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CetakRundownController extends Controller
{
    public function cetak($id)
    {
        $query = TanggalFrekuensiPelaksanaanProject::with([
            'rundownPersiapan.rundownEventPersiapan.daftarMateriPersiapan'
        ]);

        $record = QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')
            ->where('id', $id)
            ->firstOrFail();

        $pdf = Pdf::loadView('pdf.rundown', [
            'record' => $record,
            'title' => 'Rundown Event',
        ]);

        $pdf->setPaper('a4', 'portrait');

        $filename = 'Rundown-Event-' . str_replace([' ', '/', '\\'], '-', $record->nama_event ?? $id) . '.pdf';

        return $pdf->stream($filename);
    }
}
