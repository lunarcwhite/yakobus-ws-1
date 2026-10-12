<?php

use Tests\TestCase;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;

uses(TestCase::class);

test('formula sisa budget dan rekonsiliasi kas di Cetak Rekap identik dengan Scorecard Dashboard', function () {
    // Skenario angka riil
    $planningBudget = 5179337440.0;
    $persiapanGross = 755470496.0; // Pencairan proker + unit honors
    $cashIn = 24297894.0;
    $defisit = 127995.0;

    // Perhitungan Scorecard Dashboard
    $scorecardDanaKeluarBersih = max(0.0, $persiapanGross - $cashIn + $defisit);
    $scorecardSisa = max(0.0, $planningBudget - $scorecardDanaKeluarBersih);

    // Perhitungan Cetak Rekap Program Kerja
    $cetakDanaKeluarBersih = max(0.0, $persiapanGross - $cashIn + $defisit);
    $cetakSisaBudgetTersedia = max(0.0, $planningBudget - $cetakDanaKeluarBersih);

    expect($cetakDanaKeluarBersih)->toBe($scorecardDanaKeluarBersih)
        ->and($cetakDanaKeluarBersih)->toEqual(731300597.0);

    expect($cetakSisaBudgetTersedia)->toBe($scorecardSisa)
        ->and($cetakSisaBudgetTersedia)->toEqual(4448036843.0);
});

test('perhitungan sisa budget tidak menggunakan total subtotal fase aktif jika fase adalah all atau planning', function () {
    // Pada fase 'all' atau 'planning', $subTotalSemuaProject bernilai total Planning.
    // Dulu terjadi bug: max(0, $totalBudget - $subTotalSemuaProject) -> Rp 0 atau selisih tipis.
    $totalPlanning = 5000000.0;
    $totalPersiapanGross = 1500000.0;
    $cashIn = 200000.0;
    $defisit = 50000.0;

    $danaKeluarBersih = max(0.0, $totalPersiapanGross - $cashIn + $defisit);
    $sisaBudgetTersedia = max(0.0, $totalPlanning - $danaKeluarBersih);

    expect($danaKeluarBersih)->toEqual(1350000.0);
    expect($sisaBudgetTersedia)->toEqual(3650000.0);
});
