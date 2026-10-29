<?php

use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Formater\FormatTerbilang;
use Tests\TestCase;

uses(TestCase::class);

test('FormatTerbilang converts basic numbers up to 11', function () {
    expect(FormatTerbilang::make(1))->toBe('SATU')
        ->and(FormatTerbilang::make(2))->toBe('DUA')
        ->and(FormatTerbilang::make(5))->toBe('LIMA')
        ->and(FormatTerbilang::make(10))->toBe('SEPULUH')
        ->and(FormatTerbilang::make(11))->toBe('SEBELAS');
});

test('FormatTerbilang converts teens and tens correctly', function () {
    expect(FormatTerbilang::make(12))->toBe('DUA BELAS')
        ->and(FormatTerbilang::make(15))->toBe('LIMA BELAS')
        ->and(FormatTerbilang::make(19))->toBe('SEMBILAN BELAS')
        ->and(FormatTerbilang::make(20))->toBe('DUA PULUH')
        ->and(FormatTerbilang::make(45))->toBe('EMPAT PULUH LIMA')
        ->and(FormatTerbilang::make(99))->toBe('SEMBILAN PULUH SEMBILAN');
});

test('FormatTerbilang converts hundreds and thousands correctly', function () {
    expect(FormatTerbilang::make(100))->toBe('seratus')
        ->and(FormatTerbilang::make(125))->toBe('seratusDUA PULUH LIMA')
        ->and(FormatTerbilang::make(500))->toBe('LIMA RATUS')
        ->and(FormatTerbilang::make(1000))->toBe('seribu')
        ->and(FormatTerbilang::make(1500))->toBe('seribuLIMA RATUS')
        ->and(FormatTerbilang::make(25000))->toBe('DUA PULUH LIMA RIBU');
});

test('FormatTerbilang converts millions and billions correctly', function () {
    expect(FormatTerbilang::make(1000000))->toBe('SATU JUTA')
        ->and(FormatTerbilang::make(1500000))->toBe('SATU JUTA LIMA RATUS RIBU')
        ->and(FormatTerbilang::make(250000000))->toBe('DUA RATUS LIMA PULUH JUTA')
        ->and(FormatTerbilang::make(1000000000))->toBe('SATU MILIYAR');
});

test('FormatAngkaJadiMataUang formats currency values accurately', function () {
    expect(FormatAngkaJadiMataUang::rupiah(1500000))->toBe('Rp 1.500.000')
        ->and(FormatAngkaJadiMataUang::rupiah(1500000, false))->toBe('1.500.000')
        ->and(FormatAngkaJadiMataUang::rupiah(0))->toBe('Rp 0')
        ->and(FormatAngkaJadiMataUang::rupiah(null))->toBe('Rp 0');

    $arrayFormat = FormatAngkaJadiMataUang::asArray(2500000);
    expect($arrayFormat['raw'])->toBe(2500000.0)
        ->and($arrayFormat['idr'])->toBe('Rp 2.500.000');

    $htmlSnippet = FormatAngkaJadiMataUang::rupiahHtml(500000, 'Anggaran');
    expect($htmlSnippet)->toContain('Anggaran:')
        ->and($htmlSnippet)->toContain('Rp 500.000');

    // Decimal amounts preservation
    expect(FormatAngkaJadiMataUang::rupiah(100000.92))->toBe('Rp 100.000,92')
        ->and(FormatAngkaJadiMataUang::rupiah(-100000.92))->toBe('Rp -100.000,92')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.5))->toBe('Rp 1.250,5')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.12345))->toBe('Rp 1.250,12')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.12999))->toBe('Rp 1.250,13')
        ->and(FormatAngkaJadiMataUang::rupiah(-0.00001))->toBe('Rp 0')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.12345, true, 5))->toBe('Rp 1.250,12345')
        ->and(FormatAngkaJadiMataUang::rupiah(100000))->toBe('Rp 100.000');
});

