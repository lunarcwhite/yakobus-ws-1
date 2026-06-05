<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CetakKebutuhanController extends Controller
{
    public function cetak($id)
    {
        $record = TanggalFrekuensiPelaksanaanProject::with([
            'kebutuhanEventPersiapan.rincianKebutuhanEventPersiapan'
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.kebutuhan', [
            'record' => $record,
            'title' => 'Daftar Kebutuhan Event',
        ]);

        $pdf->setPaper('a4', 'portrait');

        $filename = 'Kebutuhan-Event-' . str_replace(' ', '-', $record->nama_event ?? $id) . '.pdf';

        return $pdf->stream($filename);
    }
}
