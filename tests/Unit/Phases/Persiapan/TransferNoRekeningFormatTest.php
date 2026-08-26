<?php

use App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer;

test('no_rekening attribute converts scientific notation to readable string', function () {
    $transfer = new IfJenisPengajuanPencairanAnggaranIsTransfer([
        'no_rekening' => '1.21701500000535E+14',
    ]);

    expect($transfer->no_rekening)->toBe('121701500000535');
});

test('no_rekening attribute handles lowercase exponential notation', function () {
    $transfer = new IfJenisPengajuanPencairanAnggaranIsTransfer([
        'no_rekening' => '1.21701500000535e+14',
    ]);

    expect($transfer->no_rekening)->toBe('121701500000535');
});

test('no_rekening attribute preserves leading zeros for standard account numbers', function () {
    $transfer = new IfJenisPengajuanPencairanAnggaranIsTransfer([
        'no_rekening' => '0012345678901234',
    ]);

    expect($transfer->no_rekening)->toBe('0012345678901234');
});

test('no_rekening attribute preserves formatted account numbers with dashes or spaces', function () {
    $transfer = new IfJenisPengajuanPencairanAnggaranIsTransfer([
        'no_rekening' => '121-7015-0000-0535',
    ]);

    expect($transfer->no_rekening)->toBe('121-7015-0000-0535');
});

test('no_rekening attribute handles null and empty values', function () {
    $transferNull = new IfJenisPengajuanPencairanAnggaranIsTransfer([
        'no_rekening' => null,
    ]);
    expect($transferNull->no_rekening)->toBeNull();

    $transferEmpty = new IfJenisPengajuanPencairanAnggaranIsTransfer([
        'no_rekening' => '',
    ]);
    expect($transferEmpty->no_rekening)->toBe('');
});

test('setting no_rekening converts scientific notation when assigned', function () {
    $transfer = new IfJenisPengajuanPencairanAnggaranIsTransfer();
    $transfer->no_rekening = '1.21701500000535E+14';

    expect($transfer->no_rekening)->toBe('121701500000535');
});
