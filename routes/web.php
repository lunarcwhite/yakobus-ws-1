<?php

use App\Models\ProgramKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

Route::get('/excel/seeder', function () {
    $path = public_path('excel/data_seeder.xlsx');

    if (! file_exists($path)) {
        abort(404, 'File not found.');
    }

    return Response::download($path, 'data_seeder.xlsx', [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ]);
});

Route::get('/cetak-anggaran/{record}', function (ProgramKerja $record) {

    $record->load('updateAnggaranProgramKerja');

    $pdf = Pdf::loadView('pdf.anggaran-program', ['record' => $record])
        ->setPaper('a4', 'landscape');

    $safeKode = str_replace(['/', '\\'], '-', $record->kode_program_kerja);
    $filename = 'Anggaran-'.$safeKode.'.pdf';

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    return $pdf->stream('Anggaran-'.$safeKode.'.pdf');
})->name('cetak.anggaran');
