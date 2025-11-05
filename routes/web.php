<?php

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
