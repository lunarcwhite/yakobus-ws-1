<?php

use App\Http\Controllers\PenjadwalanApiController;
use App\Http\Controllers\ProjectApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/login', [PenjadwalanApiController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // otentikasi
    Route::post('/logout', [PenjadwalanApiController::class, 'logout']);
    Route::get('/user', [PenjadwalanApiController::class, 'getCurrentUser']);

    // datanyah
    Route::get('/categories', [PenjadwalanApiController::class, 'getCategories']);
    Route::get('/activities', [PenjadwalanApiController::class, 'getActivities']);
    Route::get('/project-activities', [PenjadwalanApiController::class, 'getProject']);
    Route::get('/penjadwalan-kelas', [PenjadwalanApiController::class, 'getPenjadwalanKelas']);
    Route::get('/activities/conflicted/count', [PenjadwalanApiController::class, 'getConflictedCount']);
    Route::get('/activities/{id}', [PenjadwalanApiController::class, 'getActivity']);
    Route::get('/holidays', [PenjadwalanApiController::class, 'getHolidays']);
    Route::get('/foundations', [PenjadwalanApiController::class, 'getFoundationDays']);
    Route::get('/units', [PenjadwalanApiController::class, 'getUnits']);
    Route::get('/units/{unit_name}/activities', [PenjadwalanApiController::class, 'getActivitiesByUnit']);
    Route::get('/units/{unit_name}/projects', [PenjadwalanApiController::class, 'getProjectByUnit']);
    Route::post('/activities/{id}/approve', [PenjadwalanApiController::class, 'approveActivity']);
});

// API untuk aplikasi anggaran
Route::get('/tahun-pelajaran', [ProjectApiController::class, 'getTahunPelajaran']);
Route::get('/unit', [ProjectApiController::class, 'getDivision']);

Route::get('/project', [ProjectApiController::class, 'getProject']);
Route::get('/project/{id}', [ProjectApiController::class, 'getDetailProject']);

Route::get('/project/all/phase', [ProjectApiController::class, 'getAllProjectPhase']);
Route::get('/project/{id}/phase', [ProjectApiController::class, 'getProjectPhase']);

Route::get('/project/all/schedule', [ProjectApiController::class, 'getAllProjectTanggalPelaksanaan']);
Route::get('/project/{id}/schedule', [ProjectApiController::class, 'getProjectTanggalPelaksanaan']);

Route::get('/project/all/raci', [ProjectApiController::class, 'getAllProjectRaci']);
Route::get('/project/{id}/raci', [ProjectApiController::class, 'getProjectRaci']);

Route::get('/project/all/pic', [ProjectApiController::class, 'getAllPICProject']);
Route::get('/project/{id}/pic', [ProjectApiController::class, 'getPICProject']);
