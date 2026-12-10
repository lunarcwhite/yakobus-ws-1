<?php

use App\Http\Controllers\Api\AnggaranProgramKerjaApiController;
use App\Http\Controllers\Api\JpApiController;
use App\Http\Controllers\Api\PenjadwalanApiController;
use App\Http\Controllers\Api\PenjadwalanAuthApiController;
use App\Http\Controllers\Api\PenjadwalanEfektifApiController;
use App\Http\Controllers\Api\PenjadwalanGlobalApiController;
use App\Http\Controllers\Api\PenjadwalanKelasApiController;
use App\Http\Controllers\Api\PenjadwalanProjectApiController;
use App\Http\Controllers\Api\PenjadwalanPublicApiController;
use App\Http\Controllers\Api\ProjectApiController;
use App\Models\PenjadwalanEfektif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'throttle:api']);

Route::post('/login', [PenjadwalanAuthApiController::class, 'login'])->middleware('throttle:api.auth');

// Public/Guest Endpoints (without login)
Route::prefix('public')->middleware('throttle:api.public')->group(function () {
    Route::get('/ekskur/honor-pelatih', [\App\Http\Controllers\Api\EkskurHonorApiController::class, 'getHonorPelatih']);
    Route::get('/ekskur/rates', [\App\Http\Controllers\Api\EkskurHonorApiController::class, 'getEkskurRates']);
    Route::get('/ekskur/transport', [\App\Http\Controllers\Api\TransportHonorApiController::class, 'getTransportFee']);
    Route::get('/transport', [\App\Http\Controllers\Api\TransportHonorApiController::class, 'getTransportFee']);
    Route::get('/ekskur/gaji', [\App\Http\Controllers\Api\EkskurHonorApiController::class, 'getGajiPelatih']);
    Route::get('/bina-prestasi-akademik/honor-pelatih', [\App\Http\Controllers\Api\BinaPrestasiAkademikHonorApiController::class, 'getHonorPelatih']);
    Route::get('/bina-prestasi-akademik/rates', [\App\Http\Controllers\Api\BinaPrestasiAkademikHonorApiController::class, 'getRates']);
    Route::get('/bina-prestasi-akademik/gaji', [\App\Http\Controllers\Api\BinaPrestasiAkademikHonorApiController::class, 'getGajiPelatih']);
    Route::get('/bina-prestasi-non-akademik/honor-pelatih', [\App\Http\Controllers\Api\BinaPrestasiNonAkademikHonorApiController::class, 'getHonorPelatih']);
    Route::get('/bina-prestasi-non-akademik/rates', [\App\Http\Controllers\Api\BinaPrestasiNonAkademikHonorApiController::class, 'getRates']);
    Route::get('/bina-prestasi-non-akademik/gaji', [\App\Http\Controllers\Api\BinaPrestasiNonAkademikHonorApiController::class, 'getGajiPelatih']);
    Route::get('/pendalaman-materi/honor-pelatih', [\App\Http\Controllers\Api\PendalamanMateriHonorApiController::class, 'getHonorPelatih']);
    Route::get('/pendalaman-materi/honor-guru', [\App\Http\Controllers\Api\PendalamanMateriHonorApiController::class, 'getHonorPelatih']);
    Route::get('/pendalaman-materi/rates', [\App\Http\Controllers\Api\PendalamanMateriHonorApiController::class, 'getRates']);
    Route::get('/bimbingan-khusus/rates', [\App\Http\Controllers\Api\BimbinganKhususRatesApiController::class, 'index']);
    Route::get('/bimbingan-khusus/honor-pelatih', [\App\Http\Controllers\Api\BimbinganKhususHonorApiController::class, 'getHonorPelatih']);
    Route::get('/bimbingan-khusus/honor-guru', [\App\Http\Controllers\Api\BimbinganKhususHonorApiController::class, 'getHonorPelatih']);
    Route::get('/bimbingan-khusus/gaji', [\App\Http\Controllers\Api\BimbinganKhususHonorApiController::class, 'getGajiPelatih']);
    Route::get('/pendalaman-materi/gaji', [\App\Http\Controllers\Api\PendalamanMateriHonorApiController::class, 'getGajiPelatih']);
    Route::get('/categories', [PenjadwalanPublicApiController::class, 'getCategories']);
    Route::get('/activities/conflicted/count', [PenjadwalanPublicApiController::class, 'getConflictedCount']);
    Route::get('/holidays', [PenjadwalanPublicApiController::class, 'getHolidays']);
    Route::get('/foundations', [PenjadwalanPublicApiController::class, 'getFoundationDays']);
    Route::get('/units', [PenjadwalanPublicApiController::class, 'getUnits']);
    Route::get('/kelas', [PenjadwalanPublicApiController::class, 'getKelas']);
    Route::get('/status-approvals', [PenjadwalanPublicApiController::class, 'getStatusApprovals']);
    Route::get('/status-warna', [PenjadwalanPublicApiController::class, 'getStatusWarnaKegiatan']);
    Route::get('/activities', [PenjadwalanPublicApiController::class, 'getActivities']);
    Route::get('/activities/{id}', [PenjadwalanPublicApiController::class, 'getActivity']);
    Route::get('/units/{unit_name}/activities', [PenjadwalanPublicApiController::class, 'getActivitiesByUnit']);
    Route::get('/penjadwalan-kelas', [PenjadwalanPublicApiController::class, 'getPenjadwalanKelas']);
    Route::get('/penjadwalan-kelas/{id}', [PenjadwalanPublicApiController::class, 'showPenjadwalanKelas']);
    Route::get('/penjadwalan-efektif', [PenjadwalanPublicApiController::class, 'getPenjadwalanEfektif']);
    Route::get('/penjadwalan-efektif-kelas', [PenjadwalanPublicApiController::class, 'getPenjadwalanEfektifKelas']);
    Route::get('/penjadwalan-efektif-kelas/calendar', [PenjadwalanPublicApiController::class, 'getPenjadwalanEfektifKelasFiltered']);
    Route::get('/penjadwalan-efektif-kelas/{id}', [PenjadwalanPublicApiController::class, 'getPenjadwalanEfektifKelasOne']);
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    // otentikasi
    Route::post('/logout', [PenjadwalanAuthApiController::class, 'logout']);
    Route::get('/user', [PenjadwalanGlobalApiController::class, 'getCurrentUser']);

    // datanyah
    Route::get('/categories', [PenjadwalanGlobalApiController::class, 'getCategories']);
    Route::get('/activities/conflicted/count', [PenjadwalanGlobalApiController::class, 'getConflictedCount']);
    Route::get('/holidays', [PenjadwalanGlobalApiController::class, 'getHolidays']);
    Route::get('/foundations', [PenjadwalanGlobalApiController::class, 'getFoundationDays']);
    Route::get('/units', [PenjadwalanGlobalApiController::class, 'getUnits']);
    Route::get('/kelas', [PenjadwalanGlobalApiController::class, 'getKelas']);
    Route::get('/status-approvals', [PenjadwalanGlobalApiController::class, 'getStatusApprovals']);
    Route::get('/status-warna', [PenjadwalanGlobalApiController::class, 'getStatusWarnaKegiatan']);

    // Activities
    Route::post('/activities/{id}/approve', [PenjadwalanApiController::class, 'approveActivity']);

    Route::get('/activities', [PenjadwalanApiController::class, 'getActivities']);
    Route::get('/activities/{id}', [PenjadwalanApiController::class, 'getActivity']);
    Route::post('/activities/{id}/edit', [PenjadwalanApiController::class, 'updateActivity']);
    Route::get('/units/{unit_name}/activities', [PenjadwalanApiController::class, 'getActivitiesByUnit']);

    Route::post('/activities/{id}/toggle-active', [PenjadwalanApiController::class, 'toggleActiveOccurrence']);
    Route::post('/activities/parent/{id}/toggle-active', [PenjadwalanApiController::class, 'toggleActiveParent']);

    // Project
    Route::get('/project-activities', [PenjadwalanProjectApiController::class, 'getProject']);

    Route::get('/project-activities/{id}', [PenjadwalanProjectApiController::class, 'getOneProject']);
    Route::post('/project-activities/{id}/edit', [PenjadwalanProjectApiController::class, 'editProject']);
    Route::get('/units/{unit_name}/projects', [PenjadwalanProjectApiController::class, 'getProjectByUnit']);

    Route::post('/project-activities/{id}/toggle-active', [PenjadwalanProjectApiController::class, 'toggleActiveOccurrence']);
    Route::post('/project-activities/parent/{id}/toggle-active', [PenjadwalanProjectApiController::class, 'toggleActiveParent']);

    // PenjadwalanPembelajaran
    Route::get('/penjadwalan-kelas', [PenjadwalanKelasApiController::class, 'getPenjadwalanKelas']);
    Route::get('/penjadwalan-kelas/{id}', [PenjadwalanKelasApiController::class, 'showPenjadwalanKelas']);
    Route::post('/penjadwalan-kelas/{id}', [PenjadwalanKelasApiController::class, 'editPenjadwalanKelas']);

    // PenjadwalanEfektif
    Route::get('/penjadwalan-efektif', [PenjadwalanEfektifApiController::class, 'getPenjadwalanEfektif']);

    // PenjadwalanEfektifKelas
    Route::get('/penjadwalan-efektif-kelas', [PenjadwalanEfektifApiController::class, 'getPenjadwalanEfektifKelas']);
    Route::get('/penjadwalan-efektif-kelas/{id}', [PenjadwalanEfektifApiController::class, 'getPenjadwalanEfektifKelasOne']);
    Route::post('/penjadwalan-efektif-kelas/{id}', [PenjadwalanEfektifApiController::class, 'updatePenjadwalanEfektifKelas']);

    // JP
    Route::get('/jp-supply/{idKelas}', [JpApiController::class, 'getSupplyJp']);
    Route::get('/jp-pembelajaran/{idKelas}', [JpApiController::class, 'getJpPembelajaran']);
    Route::get('/jp-demand/{idKelas}', [JpApiController::class, 'getJpDemand']);
    Route::get('/minggu-status/{idKelas}', [JpApiController::class, 'getMingguStatus']);
});

// API untuk aplikasi anggaran
Route::middleware('throttle:api.public')->group(function () {
    Route::get('/tahun-pelajaran', [ProjectApiController::class, 'getTahunPelajaran']);
    Route::get('/unit', [ProjectApiController::class, 'getDivision']);

    Route::get('/project', [ProjectApiController::class, 'getProject']);
    Route::get('/project-hr', [ProjectApiController::class, 'getProjectHRDivision']);

    Route::get('/project/{id}', [ProjectApiController::class, 'getDetailProject']);

    Route::get('/project/all/phase', [ProjectApiController::class, 'getAllProjectPhase']);
    Route::get('/project/{id}/phase', [ProjectApiController::class, 'getProjectPhase']);

    Route::get('/project/all/schedule', [ProjectApiController::class, 'getAllProjectTanggalPelaksanaan']);
    Route::get('/project/{id}/schedule', [ProjectApiController::class, 'getProjectTanggalPelaksanaan']);

    Route::get('/project/all/raci', [ProjectApiController::class, 'getAllProjectRaci']);
    Route::get('/project/{id}/raci', [ProjectApiController::class, 'getProjectRaci']);

    Route::get('/project/all/pic', [ProjectApiController::class, 'getAllPICProject']);
    Route::get('/project/{id}/pic', [ProjectApiController::class, 'getPICProject']);

    Route::get('/anggaran-program-kerja', [AnggaranProgramKerjaApiController::class, 'index']);
});

// Centralized SSO Webhook Callbacks, Manifest, Introspect & Notifications
Route::prefix('sso/v1')->middleware('throttle:api.sso')->group(function () {
    Route::get('/manifest', [\App\Http\Controllers\Sso\SsoCallbackController::class, 'manifest']);
    Route::post('/accounts/introspect', [\App\Http\Controllers\Sso\SsoCallbackController::class, 'introspect']);
    Route::post('/link-callback', [\App\Http\Controllers\Sso\SsoCallbackController::class, 'linkCallback']);
    Route::post('/unlink-callback', [\App\Http\Controllers\Sso\SsoCallbackController::class, 'unlinkCallback']);
    Route::post('/sync-linked-account', [\App\Http\Controllers\Sso\SsoCallbackController::class, 'syncCallback']);
    Route::post('/callback/sync-liked-account', [\App\Http\Controllers\Sso\SsoCallbackController::class, 'syncCallback']);
    Route::match(['get', 'post'], '/launch', [\App\Http\Controllers\Sso\SsoLaunchController::class, 'launch']);
    Route::match(['get', 'post'], '/launch-callback', [\App\Http\Controllers\Sso\SsoLaunchController::class, 'launch']);
    Route::get('/notifications', [\App\Http\Controllers\Sso\SsoNotificationApiController::class, 'index']);
});

Route::prefix('v1/sso')->middleware('throttle:api.sso')->group(function () {
    Route::get('/notifications', [\App\Http\Controllers\Sso\SsoNotificationApiController::class, 'index']);
});

// Webhook Triggers for Automatic Data Sync from WS-4 and WS-2
Route::prefix('webhooks')->middleware('throttle:api.webhook')->group(function () {
    // WS-4 (HR) Trigger Endpoints
    Route::prefix('ws4')->middleware(\App\Http\Middleware\VerifyWs4ApiKey::class)->group(function () {
        Route::post('/sync', [\App\Http\Controllers\Api\SyncWebhookController::class, 'triggerWs4Sync']);
        Route::post('/{entity}', [\App\Http\Controllers\Api\SyncWebhookController::class, 'triggerWs4Sync']);
    });

    // WS-2 (Ekstrakurikuler & Bina Prestasi) Trigger Endpoints
    Route::prefix('ws2')->middleware(\App\Http\Middleware\VerifyWs2ApiKey::class)->group(function () {
        Route::post('/sync', [\App\Http\Controllers\Api\SyncWebhookController::class, 'triggerWs2Sync']);
        Route::post('/{entity}', [\App\Http\Controllers\Api\SyncWebhookController::class, 'triggerWs2Sync']);
    });
});

// HR (WS-4) Assessment Endpoints
Route::prefix('hr/v1')->middleware([\App\Http\Middleware\VerifyWs4ApiKey::class, 'throttle:api'])->group(function () {
    Route::get('/penilaian-fase-desain', [\App\Http\Controllers\Api\HrAssessmentApiController::class, 'designPhase']);
    Route::get('/penilaian-fase-desain/{organizationId}', [\App\Http\Controllers\Api\HrAssessmentApiController::class, 'designPhase'])
        ->whereNumber('organizationId');
    Route::get('/penilaian-fase-desain-seragam/{organization?}', [\App\Http\Controllers\Api\HrAssessmentApiController::class, 'designPhaseSeragam']);
});
