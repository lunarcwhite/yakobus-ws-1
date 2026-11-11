<?php

use App\Utils\Honor\ImportedHonorFee;

test('selects rates from the person flag, not per-meeting flags', function () {
    expect(ImportedHonorFee::select(['pelatih' => ['is_alternate' => true]], 150000, 75000, 'test'))->toBe(75000.0)
        ->and(ImportedHonorFee::select(['pelatih' => ['is_alternate' => false], 'detail_pertemuan' => [['is_alternate' => true]]], 150000, 75000, 'test'))->toBe(150000.0)
        ->and(ImportedHonorFee::select(['pelatih' => []], 150000, 75000, 'test'))->toBe(150000.0)
        ->and(ImportedHonorFee::select(['guru' => [['is_alternate' => true]]], 150000, 0, 'test', guru: true))->toBe(0.0);
});

test('rejects invalid alternate flags', function () {
    ImportedHonorFee::select(['pelatih' => ['is_alternate' => 'false']], 150000, 75000, 'test');
})->throws(RuntimeException::class, 'is_alternate harus berupa boolean');

test('rejects missing alternate rates without substituting the primary rate', function () {
    ImportedHonorFee::select(['pelatih' => ['is_alternate' => true]], 150000, null, 'test');
})->throws(RuntimeException::class, 'Fee alternate belum tersedia');
