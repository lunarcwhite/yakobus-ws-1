<?php

use App\Models\ItemAnggaran;
use App\Utils\Budget\CustomizedRateChecker;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    if (!Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->decimal('budget_item_anggaran', 15, 2)->default(0);
            $table->timestamps();
        });
    }
});

test('CustomizedRateChecker identifies unchanged rate when matching standard rate', function () {
    $item = ItemAnggaran::create([
        'budget_item_anggaran' => 150000,
    ]);

    $result = CustomizedRateChecker::check($item->id, 150000);

    expect($result['status'])->toBe('tidak_berubah')
        ->and($result['standarRate'])->toBe('Rp 150.000')
        ->and($result['rate'])->toBe('Rp 150.000')
        ->and($result['persentasePerubahan'])->toBe('0%');
});

test('CustomizedRateChecker calculates increase percentage correctly when rate is customized upwards', function () {
    $item = ItemAnggaran::create([
        'budget_item_anggaran' => 200000,
    ]);

    $result = CustomizedRateChecker::check($item->id, 250000);

    expect($result['status'])->toBe('berubah')
        ->and($result['standarRate'])->toBe('Rp 200.000')
        ->and($result['rate'])->toBe('Rp 250.000')
        ->and($result['persentasePerubahan'])->toBe('25%');
});

test('CustomizedRateChecker calculates decrease percentage correctly when rate is customized downwards', function () {
    $item = ItemAnggaran::create([
        'budget_item_anggaran' => 200000,
    ]);

    $result = CustomizedRateChecker::check($item->id, 160000);

    expect($result['status'])->toBe('berubah')
        ->and($result['standarRate'])->toBe('Rp 200.000')
        ->and($result['rate'])->toBe('Rp 160.000')
        ->and($result['persentasePerubahan'])->toBe('-20%');
});

test('CustomizedRateChecker handles non-existent item safely', function () {
    $result = CustomizedRateChecker::check(99999, 100000);

    expect($result['status'])->toBe('tidak_berubah')
        ->and($result['standarRate'])->toBe('Rp 0')
        ->and($result['rate'])->toBe('Rp 100.000')
        ->and($result['persentasePerubahan'])->toBe('0%');
});
