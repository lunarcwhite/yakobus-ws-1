<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CetakRundownController extends Controller
{
    public function cetak($id)
    {
        $record = TanggalFrekuensiPelaksanaanProject::with([
            'rundownPersiapan.rundownEventPersiapan.daftarMateriPersiapan'
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.rundown', [
            'record' => $record,
            'title' => 'Rundown Event',
        ]);

        $pdf->setPaper('a4', 'portrait');

        $filename = 'Rundown-Event-' . str_replace(' ', '-', $record->nama_event ?? $id) . '.pdf';

        return $pdf->stream($filename);
    }
}
