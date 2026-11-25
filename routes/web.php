<?php

use App\Http\Controllers\Cetak\CetakKebutuhanController;
use App\Http\Controllers\Cetak\CetakRundownController;
use App\Http\Controllers\Cetak\CetakPesertaController;
use App\Http\Controllers\Cetak\CetakPanitiaController;
use App\Http\Controllers\Cetak\CetakSdmController;
use App\Http\Controllers\Cetak\CetakProgramKerjaController;
use App\Http\Controllers\Cetak\CetakProgramKerjaInvestasi;
use App\Http\Controllers\Cetak\CetakHonorController;
use App\Http\Controllers\Cetak\CetakDokumenController;
use App\Http\Controllers\Cetak\CetakPurchasingController;
use App\Http\Controllers\Web\SubmitPerencanaanProjectController;
use App\Http\Controllers\Web\UtilityController;
use Illuminate\Support\Facades\Route;

Route::redirect('/login', '/admin/login')->name('login');

// SSO Launch & Notifications
Route::match(['get', 'post'], '/sso/launch', [\App\Http\Controllers\Sso\SsoLaunchController::class, 'launch'])->name('sso.launch');
Route::match(['get', 'post'], '/sso/v1/launch', [\App\Http\Controllers\Sso\SsoLaunchController::class, 'launch']);
Route::match(['get', 'post'], '/launch', [\App\Http\Controllers\Sso\SsoLaunchController::class, 'launch']);
Route::get('/admin/api/v1/sso/notifications', [\App\Http\Controllers\Sso\SsoNotificationApiController::class, 'index'])->name('admin.sso.notifications');

Route::get('/excel/seeder', [UtilityController::class, 'downloadSeederExcel']);
Route::get('/excel/hari_libur', [UtilityController::class, 'downloadHariLiburExcel']);
Route::get('/excel/status_warna_kegiatan', [UtilityController::class, 'downloadStatusWarnaKegiatanExcel']);

// Interactive Live API Documentation (Scalar)
Route::get('/docs/api', [\App\Http\Controllers\Web\ApiDocumentationController::class, 'index'])->name('api.docs');
Route::get('/docs/api/openapi.yaml', [\App\Http\Controllers\Web\ApiDocumentationController::class, 'spec'])->name('api.docs.spec');

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/budget/event/{record}/{phase}/export', \App\Http\Controllers\Cetak\CetakMonitoringBudgetDetailsController::class)
        ->whereNumber('record')->whereIn('phase', \App\Services\Budget\MonitoringBudgetDetails::PHASES)->name('budget.event.details.export');
    Route::get('/budget/preparation/export', \App\Http\Controllers\Cetak\CetakPreparationController::class)->name('budget.preparation.export');
    Route::get('/sso/link/initiate', [\App\Http\Controllers\Sso\SsoLaunchController::class, 'initiateLink'])->name('sso.link.initiate');
    Route::post('/initiate-sso-link', [\App\Http\Controllers\Sso\SsoLaunchController::class, 'initiateLink'])->name('ws.initiate_link');
    Route::get('/cetak-anggaran/{record}', [CetakDokumenController::class, 'cetakAnggaran'])->name('cetak.anggaran');
    Route::get('/cetak-kwitansi/{record}', [CetakDokumenController::class, 'cetakKwitansi'])->name('cetak.kwitansi');
    Route::get('/cetak-pengambilan-dana/{record}', [CetakDokumenController::class, 'cetakPengambilanDana'])->name('cetak.pengambilan-dana');
    Route::get('/cetak-kebutuhan/{id}', [CetakKebutuhanController::class, 'cetak'])->name('cetak.kebutuhan');
    Route::get('/cetak-rundown/{id}', [CetakRundownController::class, 'cetak'])->name('cetak.rundown');
    Route::get('/cetak-peserta/{id}', [CetakPesertaController::class, 'cetak'])->name('cetak.peserta');
    Route::get('/cetak-panitia/{id}', [CetakPanitiaController::class, 'cetak'])->name('cetak.panitia');
    Route::get('/cetak-sdm/{id}', [CetakSdmController::class, 'cetak'])->name('cetak.sdm');
    Route::get('/cetak-lpj/{id}', [\App\Http\Controllers\Cetak\CetakLpjController::class, 'cetak'])->name('cetak.lpj');
    Route::get('/cetak-project-report/{id}', [\App\Http\Controllers\Cetak\CetakProjectReportController::class, 'cetak'])->name('cetak.project-report');
    Route::get('/export-project-report-csv/{id}', [\App\Http\Controllers\Export\ExportProjectReportCsvController::class, 'exportSingle'])->name('export.project-report.csv');
    Route::get('/export-project-report-all-csv', [\App\Http\Controllers\Export\ExportProjectReportCsvController::class, 'exportAll'])->name('export.project-report.all-csv');
    Route::get('/cetak-group-cek/{record}', [CetakDokumenController::class, 'cetakGroupCek'])->name('cetak.group-cek');
    Route::get('/cetak-transfer-pengajuan/{record}', [CetakDokumenController::class, 'cetakTransferPengajuan'])->name('cetak.transfer-pengajuan');
    Route::get('/cetak-bukti-penerimaan/{record}', [CetakDokumenController::class, 'cetakBuktiPenerimaan'])->name('cetak.bukti-penerimaan');
    Route::get('/cetak-cash-in/{record}', [CetakDokumenController::class, 'cetakCashIn'])->name('cetak.cash-in');
    Route::get('/cetak-bukti-pengeluaran/{record}', [CetakDokumenController::class, 'cetakBuktiPengeluaran'])->name('cetak.bukti-pengeluaran');
    Route::get('/cetak-defisit/{record}', [CetakDokumenController::class, 'cetakDefisit'])->name('cetak.defisit');


    Route::get('/go-to-penjadwalan', [UtilityController::class, 'goToPenjadwalan'])->name('go.penjadwalan');

    Route::get('/program-kerja/cetak-rekap', [CetakProgramKerjaController::class, 'cetakRekap'])
        ->name('program-kerja.cetak-rekap');

    Route::get('/program-kerja/cetak-rekap-latar-belakang', [CetakProgramKerjaController::class, 'cetakRekapLatarBelakang'])
        ->name('program-kerja.cetak-rekap-latar-belakang');

    Route::get('/honor/cetak-rekap', [CetakHonorController::class, 'cetakRekap'])
        ->name('honor.cetak-rekap');

    Route::get('/program-kerja/cetak-investasi', [CetakProgramKerjaInvestasi::class, 'cetakInvestasi'])
        ->name('program-kerja.cetak-investasi');

    Route::get('/program-kerja/cetak-pengembangan-project', [CetakProgramKerjaController::class, 'cetakPengembanganProject'])
        ->name('program-kerja.cetak-pengembangan-project');

    Route::get('/purchasing/cetak-satu/{id}', [CetakPurchasingController::class, 'cetakSatu'])
        ->name('purchasing.cetak-satu');

    Route::get('/purchasing/cetak-semua', [CetakPurchasingController::class, 'cetakSemua'])
        ->name('purchasing.cetak-semua');

    Route::get('/submit/perencanaan', [SubmitPerencanaanProjectController::class, 'submitPerencanaan'])->name('submit.perencanaan');
    Route::get('/submit/perencanaan/budget', [SubmitPerencanaanProjectController::class, 'submitPerencanaanBudget'])->name('submit.perencanaan.budget');

    Route::get('/export/program-kerja-all', [CetakProgramKerjaController::class, 'exportSemuaProgramKerja'])
        ->name('export.program-kerja.all');

    Route::get('/export/jadwal/download/{export}', function (\App\Models\Export $export) {
        $user = auth()->user();

        if (! $user || $export->id_user !== $user->id || ! $export->isCompleted() || ! $export->file_path) {
            abort(403, 'Akses ditolak.');
        }

        if (! \Illuminate\Support\Facades\Storage::disk('local')->exists($export->file_path)) {
            abort(404, 'File tidak ditemukan atau sudah kedaluwarsa.');
        }

        return \Illuminate\Support\Facades\Storage::disk('local')->download($export->file_path, $export->file_name);
    })->name('export.jadwal.download');

    Route::get('/export/sebaran-fase-event', function () {
        $user = auth()->user();
        $orgIds = \App\Utils\Monitoring\MonitoringOrgFilter::normalize(request()->query('id_organization'));

        // Validasi Anti-IDOR: Non-admin tidak boleh sembarang query organisasi lain
        if ($orgIds !== null && $user && ! $user->hasRole(['SUPER_ADMIN', 'PLH'])) {
            $allowed = array_map('intval', $user->organizationIds());
            $orgIds = array_values(array_intersect($orgIds, $allowed));
            if ($orgIds === []) {
                $fallback = $user->organizationId();
                $orgIds = $fallback ? [(int) $fallback] : [];
            }
        }

        $eventQuery = \App\Models\TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja.organization', 'tanggalFrekuensiPelaksanaanProject.linimasaProgramKerja']);

        \App\Utils\Database\QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        if ($orgIds !== null) {
            $eventQuery->whereHas('programKerja', function ($q) use ($orgIds) {
                $q->whereIn('id_organization', $orgIds);
            });
        }
        $events = $eventQuery->get();

        // Inisialisasi
        $faseUrut = ['Desain', 'Perencanaan', 'Persiapan', 'Pelaksanaan', 'Evaluasi'];
        $phasesCount = array_fill_keys($faseUrut, 0);
        $perOrgSummary = []; // ['nama_org' => ['Desain' => N, ...]]

        $eventRows = [];
        foreach ($events as $event) {
            $scores = \App\Utils\Event\EventProgressCalculator::calculateEventScores($event);
            $currentPhase = $scores['fase_berjalan'];

            $unitName = $event->programKerja?->organization?->nama_organization ?? '-';

            // Hitung total per fase (keseluruhan)
            $phasesCount[$currentPhase]++;

            // Hitung per organization
            if (!isset($perOrgSummary[$unitName])) {
                $perOrgSummary[$unitName] = array_fill_keys($faseUrut, 0);
            }
            $perOrgSummary[$unitName][$currentPhase]++;

            $eventRows[] = [
                'unit' => $unitName,
                'nama_event' => $event->nama_event_dengan_tanggal ?? '-',
                'fase' => $currentPhase,
                'skor_desain' => $scores['desain'],
                'skor_perencanaan' => $scores['perencanaan'],
                'skor_persiapan' => $scores['persiapan'],
            ];
        }

        // Ubah perOrgSummary jadi array terurut untuk view
        ksort($perOrgSummary);
        $perOrgSummaryRows = [];
        foreach ($perOrgSummary as $orgName => $counts) {
            $perOrgSummaryRows[] = array_merge(['unit' => $orgName], $counts);
        }

        $unitFilterName = 'Semua Unit/Divisi';
        if ($orgIds !== null && $orgIds !== []) {
            $names = \App\Models\Organization::whereIn('id', $orgIds)->pluck('nama_organization')->toArray();
            if ($names !== []) {
                $unitFilterName = count($names) === 1 ? $names[0] : (count($names) . ' Unit (' . implode(', ', $names) . ')');
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SebaranFaseEventExport([
                'events' => $eventRows,
                'counts' => $phasesCount,
                'orgName' => $unitFilterName,
                'faseUrut' => $faseUrut,
                'perOrgSummaryRows' => $perOrgSummaryRows,
            ]),
            'sebaran-fase-event.xlsx'
        );
    })->name('export.sebaran-fase-event');
        
    Route::get('/kalender-akademik/{record}/preview', [\App\Http\Controllers\Web\KalenderAkademikController::class, 'preview'])
        ->name('kalender-akademik.preview');

    Route::get('/monitoring-keterlibatan/cetak-kalender-keterlibatan', [\App\Http\Controllers\Cetak\CetakKalenderKeterlibatanController::class, 'cetak'])
        ->name('monitoring.cetak-kalender-keterlibatan');

    Route::post('/upload-panduan-image', [\App\Http\Controllers\UploadPanduanImageController::class, 'upload'])
        ->name('upload.panduan.image');

    // System Health Monitoring Dashboard & JSON (SUPER_ADMIN only)
    Route::get('/health', function () {
        if (! auth()->user() || ! auth()->user()->hasRole('SUPER_ADMIN')) {
            abort(403, 'Akses ditolak.');
        }

        return app()->call(\Spatie\Health\Http\Controllers\HealthCheckResultsController::class);
    })->name('health');

    Route::get('/health.json', function () {
        if (! auth()->user() || ! auth()->user()->hasRole('SUPER_ADMIN')) {
            abort(403, 'Akses ditolak.');
        }

        return app()->call(\Spatie\Health\Http\Controllers\HealthCheckJsonResultsController::class);
    })->name('health.json');
});

Route::get('/download-bukti', [UtilityController::class, 'downloadBukti'])->name('download.bukti');

// bikin cron job sync setiap jam 00:00
