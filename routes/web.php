<?php

use App\Http\Controllers\Cetak\CetakKebutuhanController;
use App\Http\Controllers\Cetak\CetakRundownController;
use App\Http\Controllers\Cetak\CetakProgramKerjaController;
use App\Http\Controllers\Cetak\CetakProgramKerjaInvestasi;
use App\Http\Controllers\Cetak\CetakHonorController;
use App\Http\Controllers\Web\SubmitPerencanaanProjectController;
use App\Models\PengajuanAnggaranDiterima;
use App\Models\ProgramKerja;
use App\Utils\Formater\FormatTerbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use App\Models\PengajuanAnggaranTransfer;
use Illuminate\Support\Facades\Storage;

Route::get('/login', function () {
    return redirect('/admin/login'); // auto redirect untung handling error route login mot defined, atau gunakan route('filament.admin.auth.login')
})->name('login');

// Route::get('/admin/tanggal-frekuensi-pelaksanaan-projects', function () {
//     return redirect('/admin/tabel-persiapan-event'); // auto redirect untung handling error route login mot defined, atau gunakan route('filament.admin.auth.login')
// });

Route::get('/excel/seeder', function () {
    $path = public_path('excel/data_seeder.xlsx');

    if (! file_exists($path)) {
        abort(404, 'File not found.');
    }

    return Response::download($path, 'data_seeder.xlsx', [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ]);
});

Route::get('/excel/hari_libur', function () {
    $path = public_path('excel/hari_libur.xlsx');

    if (! file_exists($path)) {
        abort(404, 'File not found.');
    }

    return Response::download($path, 'hari_libur.xlsx', [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ]);
});

Route::get('/cetak-anggaran/{record}', function (ProgramKerja $record) {

    $record->load('updateAnggaranProgramKerja');

    $pdf = Pdf::loadView('pdf.anggaran-program', ['record' => $record])
        ->setPaper('a4', 'landscape');

    $safeKode = str_replace(['/', '\\'], '-', $record->kode_program_kerja);
    $filename = 'Anggaran-' . $safeKode . '.pdf';

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    return $pdf->stream('Anggaran-' . $safeKode . '.pdf');
})->name('cetak.anggaran');

Route::get('/cetak-kwitansi/{record}', function (PengajuanAnggaranDiterima $record) {
    $record->load([
        'pengajuanAnggaranDiambil',
        'pengajuanPencairanAnggaran.programKerja',
    ]);

    $amount = $record->pengajuanPencairanAnggaran?->total_pencairan ?? 0;
    $amountText = strtoupper(FormatTerbilang::make($amount)) . ' RUPIAH';

    $descPart1 = $record->pengajuanPencairanAnggaran?->keterangan_kebutuhan_anggaran ?? '-';
    $descPart2 = $record->pengajuanPencairanAnggaran?->programKerja?->nama_program_kerja ?? '-';
    $fullDescription = "$descPart1 - $descPart2";

    $tanggalDiambilPIC = $record->pengajuanAnggaranDiambil?->tanggal_diambil ?? '-';
    $namaYangMengambil = $record->pengajuanAnggaranDiambil?->nama_yang_mengambil ?? '-';
    $noKwitansi = $record->no_kwitansi ?? '-';

    $pdf = Pdf::loadView('pdf.kwitansi', [
        'noKwitansi' => $noKwitansi,
        'namaYangMengambil' => $namaYangMengambil,
        'amountText' => $amountText,
        'description' => $fullDescription,
        'tanggalDiambil' => $tanggalDiambilPIC,
        'amountNumber' => $amount,
    ]);

    $pdf->setPaper('a5', 'landscape');

    $pdf->setOptions(['isPhpEnabled' => true, 'chroot' => public_path()]);
    $safeNo = str_replace(['/', '\\'], '-', $noKwitansi);
    $filename = 'Kwitansi-' . $safeNo . '.pdf';

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    return $pdf->stream($filename);
})->name('cetak.kwitansi');

Route::get('/cetak-pengambilan-dana/{record}', function (\App\Models\PengajuanAnggaranDiambil $record) {
    $record->load([
        'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja',
        'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja',
        'pengajuanPencairanAnggaran.rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
    ]);

    $parent = $record->pengajuanPencairanAnggaran;

    $amount = $record->jumlah_anggaran_yang_diambil ?? 0;
    $amountText = strtoupper(FormatTerbilang::make($amount)) . ' RUPIAH';

    $uraianItems = [];
    if ($parent && $parent->rincianItemPencairanAnggaran) {
        foreach ($parent->rincianItemPencairanAnggaran as $rincian) {
            $katName = $rincian->anggaranProgramKerja->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran ?? '';
            $ket = $rincian->keterangan ?? '';
            if ($katName) {
                $uraianItems[] = $ket ? "{$katName} ({$ket})" : $katName;
            }
        }
    }
    $fullDescription = count($uraianItems) > 0 ? implode(', ', $uraianItems) : '-';

    $tanggalDiambilPIC = $record->tanggal_diambil ?? '-';
    $namaYangMengambil = $record->nama_yang_mengambil ?? '-';
    $noKwitansi = $record->no_kwitansi ?? '-';

    $pdf = Pdf::loadView('pdf.kwitansi', [
        'noKwitansi' => $noKwitansi,
        'namaYangMengambil' => $namaYangMengambil,
        'amountText' => $amountText,
        'description' => $fullDescription,
        'tanggalDiambil' => $tanggalDiambilPIC,
        'amountNumber' => $amount,
    ]);

    $pdf->setPaper('a5', 'landscape');

    $pdf->setOptions(['isPhpEnabled' => true, 'chroot' => public_path()]);
    $safeNo = str_replace(['/', '\\'], '-', $noKwitansi);
    $filename = 'Kwitansi-' . $safeNo . '.pdf';

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    return $pdf->stream($filename);
})->name('cetak.pengambilan-dana');

Route::get('/cetak-kebutuhan/{id}', [CetakKebutuhanController::class, 'cetak'])->name('cetak.kebutuhan');
Route::get('/cetak-rundown/{id}', [CetakRundownController::class, 'cetak'])->name('cetak.rundown');
Route::get('/cetak-lpj/{id}', [\App\Http\Controllers\Cetak\CetakLpjController::class, 'cetak'])->name('cetak.lpj');
Route::get('/cetak-project-report/{id}', [\App\Http\Controllers\Cetak\CetakProjectReportController::class, 'cetak'])->name('cetak.project-report');

Route::get('/cetak-group-cek/{record}', function (\App\Models\GroupCek $record) {
    $record->load([
        'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja.organization',
        'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
        'pengajuanPencairanAnggaran.rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
    ]);

    $pdf = Pdf::loadView('cetak.group-cek', ['record' => $record])
        ->setPaper('a4', 'landscape');

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    $safeNo = str_replace(['/', '\\'], '-', $record->no_cek ?? 'draft');
    return $pdf->stream('GroupCek-' . $safeNo . '.pdf');
})->name('cetak.group-cek');

Route::get('/cetak-transfer-pengajuan/{record}', function (\App\Models\PengajuanPencairanAnggaran $record) {
    $record->load([
        'tanggalPelaksanaanKegiatan.programKerja.organization',
        'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
        'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
        'ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer',
    ]);

    $pdf = Pdf::loadView('cetak.transfer-pengajuan', ['record' => $record])
        ->setPaper('a5', 'landscape');

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    return $pdf->stream('Transfer-Pengajuan-' . $record->id . '.pdf');
})->name('cetak.transfer-pengajuan');

Route::get('/cetak-bukti-penerimaan/{record}', function (\App\Models\BuktiPenerimaan $record) {
    $record->load([
        'cashIns.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
        'cashIns.transferCashIn',
    ]);

    $pdf = Pdf::loadView('cetak.bukti-penerimaan', ['record' => $record])
        ->setPaper('a4', 'landscape');

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    $safeNo = str_replace(['/', '\\'], '-', $record->no_bukti ?? 'draft');
    return $pdf->stream('Receipt-' . $safeNo . '.pdf');
})->name('cetak.bukti-penerimaan');

Route::get('/cetak-cash-in/{record}', function (\App\Models\CashIn $record) {
    $record->load([
        'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
        'transferCashIn',
        'buktiPenerimaan',
    ]);

    $pdf = Pdf::loadView('cetak.cash-in-receipt', ['record' => $record])
        ->setPaper('a4', 'landscape');

    $pdf->getDomPDF()->setHttpContext(
        stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ])
    );

    return $pdf->stream('CashIn-Receipt-' . $record->id . '.pdf');
})->name('cetak.cash-in');

Route::get('/go-to-penjadwalan', function () {
    $user = auth()->user();

    if (! $user) {
        abort(401, 'Not authenticated');
    }

    // Create token for this redirect
    $token = $user->createToken('penjadwalan-access')->plainTextToken;

    $baseUrl = config('app.penjadwalanroute');

    return redirect()->away($baseUrl . '?token=' . urlencode($token));
})->middleware('auth')->name('go.penjadwalan');

Route::get('/program-kerja/cetak-rekap', [CetakProgramKerjaController::class, 'cetakRekap'])
    ->name('program-kerja.cetak-rekap')
    ->middleware(['auth']);

Route::get('/honor/cetak-rekap', [CetakHonorController::class, 'cetakRekap'])
    ->name('honor.cetak-rekap')
    ->middleware(['auth']);

Route::get('/program-kerja/cetak-investasi', [CetakProgramKerjaInvestasi::class, 'cetakInvestasi'])
    ->name('program-kerja.cetak-investasi')
    ->middleware(['auth']);

Route::get('/program-kerja/cetak-pengembangan-project', [CetakProgramKerjaController::class, 'cetakPengembanganProject'])
    ->name('program-kerja.cetak-pengembangan-project')
    ->middleware(['auth']);

Route::get('/submit/perencanaan', [SubmitPerencanaanProjectController::class, 'submitPerencanaan'])->name('submit.perencanaan');
Route::get('/submit/perencanaan/budget', [SubmitPerencanaanProjectController::class, 'submitPerencanaanBudget'])->name('submit.perencanaan.budget');

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/export/program-kerja-all', [CetakProgramKerjaController::class, 'exportSemuaProgramKerja'])
        ->name('export.program-kerja.all');
        
    Route::get('/kalender-akademik/{record}/preview', [\App\Http\Controllers\Web\KalenderAkademikController::class, 'preview'])
        ->name('kalender-akademik.preview');

    Route::post('/upload-panduan-image', [\App\Http\Controllers\UploadPanduanImageController::class, 'upload'])
        ->name('upload.panduan.image');
});

Route::get('/download-bukti', function (Request $request) {
    $encryptedId = $request->query('token');

    try {
        $decryptedId = Crypt::decryptString($encryptedId);
    } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
        abort(403, 'Tautan tidak valid.');
    }

    $transfer = PengajuanAnggaranTransfer::findOrFail($decryptedId);

    if (!$transfer->bukti_transfer) {
        abort(404, 'Bukti transfer tidak ditemukan.');
    }

    $path = $transfer->bukti_transfer;

    if (!Storage::disk('public')->exists($path)) {
        abort(404, 'File tidak ditemukan di storage.');
    }

    return Storage::disk('public')->download($path);
})->name('download.bukti');

// bikin cron job sync setiap jam 00:00
