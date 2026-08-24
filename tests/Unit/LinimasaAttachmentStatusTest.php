<?php

use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use Tests\TestCase;

uses(TestCase::class);

function triggerSavingEvent($model) {
    $closure = function () {
        return $this->fireModelEvent('saving');
    };
    return $closure->call($model);
}

test('LinimasaEventFrekuensi auto-sets status=1 and aktual_selesai when url_file is set', function () {
    $model = new LinimasaEventFrekuensi();
    $model->kegiatan = 'Test Task';
    $model->url_file = 'linimasa/persiapan/test.pdf';
    $model->status = 0;
    $model->aktual_selesai = null;
    
    // Trigger saving model hook
    triggerSavingEvent($model);

    expect($model->status)->toBe(1)
        ->and($model->aktual_selesai)->toBe(now()->toDateString());
});

test('LinimasaEventFrekuensi resets status=0 and aktual_selesai when url_file is cleared', function () {
    $model = new LinimasaEventFrekuensi();
    $model->kegiatan = 'Test Task';
    $model->url_file = 'linimasa/persiapan/test.pdf';
    $model->syncOriginal(); // Simulate saved model state
    
    // Now clear file (making it dirty)
    $model->url_file = null;
    triggerSavingEvent($model);

    expect($model->status)->toBe(0)
        ->and($model->aktual_selesai)->toBeNull();
});

test('LinimasaProgramKerja auto-sets status=1 and aktual_selesai when url_file is set', function () {
    $model = new LinimasaProgramKerja();
    $model->kegiatan = 'Test Planning Task';
    $model->url_file = 'linimasa/perencanaan/test.pdf';
    $model->status = 0;
    $model->aktual_selesai = null;

    triggerSavingEvent($model);

    expect($model->status)->toBe(1)
        ->and($model->aktual_selesai)->toBe(now()->toDateString());
});

test('LinimasaProgramKerja resets status=0 and aktual_selesai when url_file is cleared', function () {
    $model = new LinimasaProgramKerja();
    $model->kegiatan = 'Test Planning Task';
    $model->url_file = 'linimasa/perencanaan/test.pdf';
    $model->syncOriginal();

    // Clear file
    $model->url_file = null;
    triggerSavingEvent($model);

    expect($model->status)->toBe(0)
        ->and($model->aktual_selesai)->toBeNull();
});
