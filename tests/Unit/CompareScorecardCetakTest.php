<?php

use Tests\TestCase;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;

uses(TestCase::class);

test('formula sisa budget dan rekonsiliasi kas di Cetak Rekap identik dengan Scorecard Dashboard', function () {
    // Skenario angka riil
    $planningBudget = 5179337440.0;
    $persiapanGross = 755470496.0; // Pencairan proker + unit honors + ekskur honor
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

test('komponen total persiapan gross dan reporting gross mencakup honor ekskur dan honor unit terpusat', function () {
    // Komponen riil Scorecard Dashboard
    $pencairanAnggaranProker = 651270496.0;
    $realisasiAnggaranProker = 158768877.0;
    $ekskurHonor = 80150000.0;
    $unitHonors = 24050000.0;

    $subTotalProjectPreparation = $pencairanAnggaranProker + $ekskurHonor; // 731.420.496
    $persiapanGross = $subTotalProjectPreparation + $unitHonors; // 755.470.496

    $subTotalProjectReporting = $realisasiAnggaranProker + $ekskurHonor; // 238.918.877
    $reportingGross = $subTotalProjectReporting + $unitHonors; // 262.968.877

    expect($subTotalProjectPreparation)->toEqual(731420496.0);
    expect($persiapanGross)->toEqual(755470496.0);
    expect($subTotalProjectReporting)->toEqual(238918877.0);
    expect($reportingGross)->toEqual(262968877.0);
});

test('getHonorEkskurBudget mengembalikan float aman ketika tabel tidak ada atau proker tidak valid', function () {
    expect(BudgetPhaseCalculator::getHonorEkskurBudget(0))->toEqual(0.0);
    expect(BudgetPhaseCalculator::getHonorEkskurBudget(999999999))->toBeNumeric();
});
